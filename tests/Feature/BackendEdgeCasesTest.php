<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BackendEdgeCasesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // These fixtures exist only in memory. Never reset the project's database.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('role'); $t->string('status');
            $t->string('first_name')->default('Test'); $t->string('last_name')->default('User');
            $t->string('email')->nullable(); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('personal_access_tokens', function (Blueprint $t) {
            $t->id(); $t->morphs('tokenable'); $t->string('name'); $t->string('token', 64)->unique();
            $t->text('abilities')->nullable(); $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at')->nullable(); $t->timestamps();
        });
        Schema::create('patients', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id')->nullable(); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('admissions', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('patient_id'); $t->unsignedBigInteger('doctor_id');
            $t->string('status'); $t->dateTime('admission_date'); $t->dateTime('discharge_date')->nullable();
        });
        Schema::create('clinical_instructions', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('admission_id'); $t->unsignedBigInteger('doctor_id');
            $t->string('status'); $t->string('title')->default('Test'); $t->timestamps();
        });
        foreach (['doctor', 'nurse', 'patient', 'admin', 'caregiver'] as $index => $role) {
            DB::table('users')->insert(['id' => $index + 1, 'role' => $role, 'status' => 'active', 'created_at' => '2026-01-01 00:00:00']);
        }
        DB::table('patients')->insert([
            ['id' => 1, 'user_id' => 3, 'created_at' => '2026-01-01 00:00:00'],
            ['id' => 2, 'user_id' => null, 'created_at' => '2026-01-03 00:00:00'],
        ]);
        DB::table('admissions')->insert([
            'id' => 1, 'patient_id' => 1, 'doctor_id' => 1, 'status' => 'admitted', 'admission_date' => '2026-01-01 00:00:00',
        ]);
        DB::table('clinical_instructions')->insert([
            'id' => 1, 'admission_id' => 1, 'doctor_id' => 1, 'status' => 'pending',
        ]);
    }

    private function loginAs(int $id): void
    {
        $user = User::findOrFail($id);
        $token = $user->createToken('edge-test', [$user->role])->plainTextToken;
        $this->withHeaders(['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json']);
    }

    public function test_inactive_account_cannot_use_an_existing_token_for_profile(): void
    {
        $this->loginAs(1);
        DB::table('users')->where('id', 1)->update(['status' => 'suspended']);
        $this->getJson('/api/profile')->assertForbidden();
    }

    public function test_old_doctor_cannot_read_or_edit_after_reassignment(): void
    {
        $this->loginAs(1);
        DB::table('admissions')->where('id', 1)->update(['doctor_id' => 99]);
        $this->getJson('/api/clinical-instructions/1')->assertForbidden();
        $this->patchJson('/api/clinical-instructions/1', ['title' => 'Forbidden edit'])->assertForbidden();
        $this->assertDatabaseHas('clinical_instructions', ['id' => 1, 'title' => 'Test']);
    }

    public function test_medication_cannot_use_cancelled_instruction(): void
    {
        $this->loginAs(4);
        DB::table('clinical_instructions')->where('id', 1)->update(['status' => 'cancelled']);
        $this->postJson('/api/medication-records', [
            'admission_id' => 1, 'clinical_instruction_id' => 1, 'medication_name' => 'TEST ONLY',
            'dosage' => 1, 'dosage_unit' => 'test-unit', 'administered_at' => now()->toIso8601String(),
        ])->assertStatus(409);
    }

    public function test_future_medication_and_overflow_dosage_are_validation_errors(): void
    {
        $this->loginAs(4);
        $this->postJson('/api/medication-records', [
            'admission_id' => 1, 'clinical_instruction_id' => 1, 'medication_name' => 'TEST ONLY',
            'dosage' => 100000000, 'dosage_unit' => 'test-unit', 'administered_at' => now()->addDay()->toIso8601String(),
        ])->assertUnprocessable()->assertJsonValidationErrors(['dosage', 'administered_at']);
    }

    public function test_alert_rejects_patient_admission_mismatch(): void
    {
        $this->loginAs(4);
        $this->postJson('/api/clinical-alerts', [
            'admission_id' => 1, 'patient_id' => 2, 'alert_code' => 'test', 'title' => 'Test alert', 'severity' => 'low',
        ])->assertUnprocessable();
    }

    public function test_caregiver_cannot_manage_groups_or_assign_home_tasks(): void
    {
        Schema::create('home_care_tasks', fn (Blueprint $t) => $t->id());
        DB::table('home_care_tasks')->insert(['id' => 999]);
        $this->loginAs(5);
        $this->postJson('/api/care-groups', ['patient_id' => 1, 'name' => 'Forbidden'])->assertForbidden();
        $this->patchJson('/api/home-care-tasks/999/assign', ['assigned_member_id' => 1])->assertForbidden();
    }

    public function test_report_rejects_missing_and_reversed_dates(): void
    {
        $this->loginAs(4);
        $this->getJson('/api/dashboard/reports')->assertUnprocessable();
        $this->getJson('/api/dashboard/reports?date_from=2026-02-01&date_to=2026-01-01')->assertUnprocessable();
    }

    public function test_report_counts_date_boundaries_and_discharge_events_separately(): void
    {
        Schema::create('appointments', function (Blueprint $t) {
            $t->id(); $t->dateTime('scheduled_at'); $t->string('status');
        });
        Schema::create('home_care_tasks', function (Blueprint $t) {
            $t->id(); $t->dateTime('scheduled_at'); $t->string('status');
        });
        DB::table('admissions')->insert([
            'patient_id' => 2, 'doctor_id' => 1, 'status' => 'discharged',
            'admission_date' => '2025-12-31 23:59:59', 'discharge_date' => '2026-01-01 23:59:59',
        ]);
        DB::table('appointments')->insert([
            ['scheduled_at' => '2026-01-01 00:00:00', 'status' => 'completed'],
            ['scheduled_at' => '2026-01-01 23:59:59', 'status' => 'cancelled'],
            ['scheduled_at' => '2026-01-02 00:00:00', 'status' => 'scheduled'],
        ]);
        DB::table('home_care_tasks')->insert([
            ['scheduled_at' => '2026-01-01 12:00:00', 'status' => 'completed'],
            ['scheduled_at' => '2026-01-02 00:00:00', 'status' => 'pending'],
        ]);
        $this->loginAs(4);
        $this->getJson('/api/dashboard/reports?date_from=2026-01-01&date_to=2026-01-01')->assertOk()
            ->assertJsonPath('reports.admissions.total', 1)
            ->assertJsonPath('reports.admissions.active', 1)
            ->assertJsonPath('reports.admissions.discharged', 0)
            ->assertJsonPath('reports.admissions.discharge_events_in_period', 1)
            ->assertJsonPath('reports.appointments.total', 2)
            ->assertJsonPath('reports.appointments.completed', 1)
            ->assertJsonPath('reports.appointments.cancelled', 1)
            ->assertJsonPath('reports.home_care_tasks.total', 1)
            ->assertJsonPath('reports.new_patients', 1)
            ->assertJsonPath('reports.new_users', 5);
    }

    private function invitationFixture(): string
    {
        Schema::create('patient_caregivers', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('patient_id'); $t->unsignedBigInteger('caregiver_id');
            $t->boolean('is_active'); $t->boolean('can_invite_members'); $t->string('access_level');
            $t->dateTime('valid_from')->nullable(); $t->dateTime('valid_until')->nullable();
        });
        Schema::create('caregiver_invitations', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('patient_id'); $t->unsignedBigInteger('invited_by');
            $t->string('token_hash'); $t->string('status'); $t->string('access_level');
            $t->string('invited_email'); $t->dateTime('expires_at'); $t->dateTime('revoked_at')->nullable(); $t->timestamps();
        });
        DB::table('patient_caregivers')->insert([
            'patient_id' => 1, 'caregiver_id' => 5, 'is_active' => true,
            'can_invite_members' => true, 'access_level' => 'full',
        ]);
        $token = str_repeat('a', 64);
        DB::table('caregiver_invitations')->insert([
            'patient_id' => 1, 'invited_by' => 5, 'token_hash' => hash('sha256', $token),
            'status' => 'pending', 'access_level' => 'full', 'invited_email' => 'fake@example.test',
            'expires_at' => now()->addDay(),
        ]);
        return $token;
    }

    public function test_expired_invitation_cannot_create_a_user(): void
    {
        $token = $this->invitationFixture();
        DB::table('caregiver_invitations')->update(['expires_at' => now()->subDay()]);
        $this->postJson('/api/caregiver-invitations/'.$token.'/accept')->assertStatus(410);
        $this->assertDatabaseHas('caregiver_invitations', ['status' => 'expired']);
        $this->assertDatabaseCount('users', 5);
    }

    public function test_downgraded_inviter_cannot_grant_old_higher_access(): void
    {
        $token = $this->invitationFixture();
        DB::table('patient_caregivers')->update(['access_level' => 'basic']);
        $this->postJson('/api/caregiver-invitations/'.$token.'/accept')->assertStatus(410);
        $this->assertDatabaseHas('caregiver_invitations', ['status' => 'revoked']);
        $this->assertDatabaseCount('users', 5);
    }

    public function test_invitation_for_deleted_patient_returns_not_found(): void
    {
        $token = $this->invitationFixture();
        DB::table('patients')->where('id', 1)->update(['deleted_at' => now()]);
        $this->postJson('/api/caregiver-invitations/'.$token.'/accept')->assertNotFound();
        $this->assertDatabaseCount('users', 5);
    }

    public function test_inviter_cannot_create_invitation_above_own_level(): void
    {
        $this->invitationFixture();
        DB::table('patient_caregivers')->update(['access_level' => 'basic']);
        $this->loginAs(5);
        $this->postJson('/api/patients/1/caregiver-invitations', [
            'email' => 'another@example.test', 'relationship' => 'Test', 'access_level' => 'full',
        ])->assertForbidden();
        $this->assertDatabaseCount('caregiver_invitations', 1);
    }

    public function test_pending_hospital_task_cannot_start_or_complete_after_discharge(): void
    {
        Schema::create('departments', function (Blueprint $t) { $t->id(); $t->boolean('is_active'); });
        Schema::create('rooms', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('department_id'); });
        Schema::table('admissions', fn (Blueprint $t) => $t->unsignedBigInteger('room_id')->nullable());
        (require database_path('migrations/2026_12_26_000011_create_nurse_shifts_table.php'))->up();
        Schema::create('care_tasks', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('admission_id');
            $t->unsignedBigInteger('assigned_nurse_id'); $t->string('status');
        });
        DB::table('care_tasks')->insert(['id' => 1, 'admission_id' => 1, 'assigned_nurse_id' => 2, 'status' => 'pending']);
        DB::table('admissions')->where('id', 1)->update(['status' => 'discharged']);
        $this->loginAs(2);
        $this->patchJson('/api/care-tasks/1/start')->assertForbidden();
        $this->patchJson('/api/care-tasks/1/complete')->assertForbidden();
        $this->assertDatabaseHas('care_tasks', ['id' => 1, 'status' => 'pending']);
    }

    public function test_future_or_overflow_vitals_return_validation_errors(): void
    {
        Schema::create('vital_types', fn (Blueprint $t) => $t->id());
        DB::table('vital_types')->insert(['id' => 1]);
        $this->loginAs(2);
        $this->postJson('/api/vital-signs', [
            'admission_id' => 1, 'vital_type_id' => 1, 'value' => 100000000,
            'measured_at' => now()->addDay()->toIso8601String(),
        ])->assertUnprocessable()->assertJsonValidationErrors(['value', 'measured_at']);
    }

    public function test_cannot_mark_someone_elses_notification_as_read(): void
    {
        Schema::create('notifications', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id'); $t->timestamp('read_at')->nullable(); $t->timestamps();
        });
        DB::table('notifications')->insert(['id' => 1, 'user_id' => 1]);
        $this->loginAs(2);
        $this->patchJson('/api/my/notifications/1/read')->assertForbidden();
        $this->assertDatabaseHas('notifications', ['id' => 1, 'read_at' => null]);
    }

    public function test_token_with_wrong_ability_cannot_use_doctor_endpoints(): void
    {
        $token = User::findOrFail(1)->createToken('wrong-ability', ['caregiver'])->plainTextToken;
        $this->withHeaders(['Authorization' => 'Bearer '.$token]);
        $this->getJson('/api/clinical/patients')->assertForbidden();
    }
}
