<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PatientPortalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // This suite uses an isolated in-memory database, never the project database.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('role'); $t->string('status'); $t->softDeletes();
        });
        Schema::create('patients', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id')->nullable();
            $t->string('first_name'); $t->string('last_name'); $t->softDeletes();
        });
        Schema::create('patient_caregivers', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('patient_id'); $t->unsignedBigInteger('caregiver_id');
            $t->string('access_level'); $t->boolean('is_active');
            $t->dateTime('valid_from')->nullable(); $t->dateTime('valid_until')->nullable();
        });
        Schema::create('personal_access_tokens', function (Blueprint $t) {
            $t->id(); $t->morphs('tokenable'); $t->string('name'); $t->string('token', 64)->unique();
            $t->text('abilities')->nullable(); $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at')->nullable(); $t->timestamps();
        });
        DB::table('users')->insert(['id' => 1, 'role' => 'caregiver', 'status' => 'active']);
        DB::table('patients')->insert([
            ['id' => 1, 'first_name' => 'Test', 'last_name' => 'One'],
            ['id' => 2, 'first_name' => 'Private', 'last_name' => 'Two'],
        ]);
        DB::table('patient_caregivers')->insert([
            'patient_id' => 1, 'caregiver_id' => 1, 'access_level' => 'basic', 'is_active' => true,
        ]);
        $token = User::findOrFail(1)->createToken('test', ['caregiver'])->plainTextToken;
        $this->withHeaders(['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json']);
    }

    public function test_basic_access_lists_only_linked_patient_and_blocks_clinical_data(): void
    {
        $this->getJson('/api/portal/patients')->assertOk()->assertJsonCount(1, 'patients.data');
        $this->getJson('/api/portal/patients/1')->assertOk();
        $this->getJson('/api/portal/patients/2')->assertForbidden();
        $this->getJson('/api/portal/patients/1/appointments')->assertForbidden();
        $this->getJson('/api/portal/patients/1/vital-signs')->assertForbidden();
    }

    public function test_expired_or_revoked_authorization_blocks_access(): void
    {
        DB::table('patient_caregivers')->update(['valid_until' => now()->subDay()]);
        $this->getJson('/api/portal/patients/1')->assertForbidden();
        DB::table('patient_caregivers')->update(['valid_until' => null, 'is_active' => false]);
        $this->getJson('/api/portal/patients/1')->assertForbidden();
    }

    public function test_limited_access_still_blocks_full_medical_records(): void
    {
        DB::table('patient_caregivers')->update(['access_level' => 'limited']);
        $this->getJson('/api/portal/patients/1/instructions')->assertForbidden();
        $this->getJson('/api/portal/patients/1/medication-records')->assertForbidden();
    }

    public function test_full_access_only_returns_instructions_marked_for_family(): void
    {
        Schema::create('admissions', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('patient_id');
        });
        Schema::create('clinical_instructions', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('admission_id'); $t->string('title');
            $t->text('description'); $t->string('priority'); $t->string('status');
            $t->dateTime('issued_at'); $t->dateTime('due_at')->nullable();
            $t->boolean('visible_to_family'); $t->boolean('visible_to_patient');
        });
        DB::table('admissions')->insert([['id' => 1, 'patient_id' => 1], ['id' => 2, 'patient_id' => 2]]);
        foreach ([[1, true, 'Visible'], [1, false, 'Hidden'], [2, true, 'Other patient']] as [$admission, $visible, $title]) {
            DB::table('clinical_instructions')->insert([
                'admission_id' => $admission, 'title' => $title, 'description' => 'Test instruction',
                'priority' => 'medium', 'status' => 'pending', 'issued_at' => now(),
                'visible_to_family' => $visible, 'visible_to_patient' => true,
            ]);
        }
        DB::table('patient_caregivers')->update(['access_level' => 'full']);
        $this->getJson('/api/portal/patients/1/instructions')->assertOk()
            ->assertJsonCount(1, 'instructions.data')
            ->assertJsonPath('instructions.data.0.title', 'Visible');
    }

    public function test_patient_account_cannot_view_another_patient(): void
    {
        DB::table('users')->where('id', 1)->update(['role' => 'patient']);
        DB::table('patients')->where('id', 1)->update(['user_id' => 1]);
        $token = User::findOrFail(1)->createToken('patient-test', ['patient'])->plainTextToken;
        $this->withHeaders(['Authorization' => 'Bearer '.$token]);
        $this->getJson('/api/portal/patients/1')->assertOk();
        $this->getJson('/api/portal/patients/2')->assertForbidden();
    }

    public function test_task_notification_is_created_only_for_relevant_changes(): void
    {
        Schema::create('care_tasks', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('assigned_nurse_id');
            $t->string('title'); $t->text('description')->nullable(); $t->string('status'); $t->timestamps();
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id'); $t->unsignedBigInteger('care_task_id');
            $t->string('title'); $t->text('message'); $t->string('type'); $t->string('priority'); $t->timestamps();
        });
        DB::table('users')->insert(['id' => 2, 'role' => 'nurse', 'status' => 'active']);
        $task = \App\Models\CareTask::create([
            'assigned_nurse_id' => 2, 'title' => 'Example task', 'status' => 'pending',
        ]);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('notifications', ['user_id' => 2, 'care_task_id' => $task->id]);
        $task->update(['description' => 'Updated description']);
        $this->assertDatabaseCount('notifications', 1);
        $task->update(['status' => 'completed']);
        $this->assertDatabaseCount('notifications', 2);
    }

    public function test_doctor_patient_list_excludes_other_doctors_patients(): void
    {
        Schema::table('patients', fn (Blueprint $t) => $t->string('medical_record_number')->nullable());
        Schema::create('admissions', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('patient_id'); $t->unsignedBigInteger('doctor_id');
        });
        DB::table('admissions')->insert([
            ['patient_id' => 1, 'doctor_id' => 1], ['patient_id' => 2, 'doctor_id' => 99],
        ]);
        DB::table('users')->where('id', 1)->update(['role' => 'doctor']);
        $token = User::findOrFail(1)->createToken('doctor-test', ['doctor'])->plainTextToken;
        $this->withHeaders(['Authorization' => 'Bearer '.$token]);
        $this->getJson('/api/clinical/patients')->assertOk()
            ->assertJsonCount(1, 'patients.data')->assertJsonPath('patients.data.0.id', 1);
        $this->getJson('/api/clinical/patients/2')->assertForbidden();
    }

    public function test_api_errors_do_not_expose_debug_details(): void
    {
        config(['app.debug' => true]);
        $response = $this->getJson('/api/portal/patients/2')->assertForbidden();
        foreach (['trace', 'file', 'line', 'exception'] as $field) {
            $this->assertArrayNotHasKey($field, $response->json());
        }
    }
}
