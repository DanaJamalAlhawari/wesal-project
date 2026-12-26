<?php

namespace Tests\Feature;

use App\Models\FamilyMember;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FollowUpTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('role'); $t->string('status'); $t->string('first_name')->default('Test'); $t->string('last_name')->default('User'); $t->softDeletes();
        });
        Schema::create('patients', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id')->nullable(); $t->string('first_name'); $t->string('last_name'); $t->softDeletes();
        });
        Schema::create('admissions', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('patient_id'); $t->unsignedBigInteger('doctor_id'); $t->string('status'); $t->dateTime('discharge_date')->nullable();
        });
        Schema::create('vital_types', function (Blueprint $t) {
            $t->id(); $t->string('code'); $t->boolean('supports_secondary_value'); $t->boolean('is_active');
        });
        Schema::create('personal_access_tokens', function (Blueprint $t) {
            $t->id(); $t->morphs('tokenable'); $t->string('name'); $t->string('token', 64)->unique(); $t->text('abilities')->nullable();
            $t->timestamp('last_used_at')->nullable(); $t->timestamp('expires_at')->nullable(); $t->timestamps();
        });
        (require database_path('migrations/2026_12_26_000008_create_family_code_access_tables.php'))->up();
        (require database_path('migrations/2026_12_26_000009_create_follow_up_requests_and_readings.php'))->up();
        (require database_path('migrations/2026_12_26_000015_add_follow_up_type_details.php'))->up();
        foreach ([1 => 'doctor', 2 => 'patient', 3 => 'doctor'] as $id => $role) DB::table('users')->insert(['id' => $id, 'role' => $role, 'status' => 'active']);
        DB::table('patients')->insert(['id' => 1, 'user_id' => 2, 'first_name' => 'Fake', 'last_name' => 'Patient']);
        DB::table('admissions')->insert(['id' => 1, 'patient_id' => 1, 'doctor_id' => 1, 'status' => 'discharged', 'discharge_date' => now()->subDay()]);
        DB::table('vital_types')->insert(['id' => 1, 'code' => 'blood_pressure', 'supports_secondary_value' => true, 'is_active' => true]);
        DB::table('family_access_codes')->insert(['patient_id' => 1, 'code_hash' => hash('sha256', 'TEST'), 'version' => 1, 'is_active' => true, 'created_by' => 1]);
        FamilyMember::create(['patient_id' => 1, 'name' => 'Test Sister', 'normalized_name' => 'test sister', 'relationship' => 'sister', 'code_version' => 1, 'is_active' => true]);
    }

    private function asUser(int $id): void
    {
        $user = User::findOrFail($id); $this->asToken($user->createToken('test', [$user->role])->plainTextToken);
    }

    private function asFamily(): void { $this->asToken(FamilyMember::first()->createToken('test', ['family'])->plainTextToken); }
    private function asToken(string $token): void { app('auth')->forgetGuards(); $this->withHeaders(['Authorization' => 'Bearer '.$token]); }

    private function monitoring(): int
    {
        $this->asUser(1);
        return $this->postJson('/api/clinical/follow-up-requests', ['admission_id' => 1, 'type' => 'monitoring', 'title' => 'Test BP follow-up',
            'instructions' => 'Synthetic instruction', 'frequency' => 'As directed', 'vital_type_id' => 1, 'unit' => 'mmHg',
            'starts_on' => today()->toDateString(), 'ends_on' => today()->addDays(6)->toDateString()])
            ->assertCreated()->json('request.id');
    }

    private function reading(): array { return ['value' => 120, 'secondary_value' => 80, 'measured_at' => now()->toIso8601String()]; }

    public function test_doctor_request_reaches_family_and_family_reading_reaches_doctor(): void
    {
        $id = $this->monitoring(); $this->asFamily();
        $this->getJson('/api/family/follow-up-requests')->assertOk()->assertJsonPath('requests.data.0.id', $id);
        $this->postJson('/api/family/follow-up-requests/'.$id.'/readings', $this->reading())->assertCreated()->assertJsonPath('reading.family_member_id', 1);
        $this->asUser(1);
        $this->getJson('/api/clinical/follow-up-requests/'.$id.'/readings')->assertOk()->assertJsonPath('readings.data.0.family_member.name', 'Test Sister');
    }

    public function test_doctor_file_filters_requests_by_admission_and_reading_type(): void
    {
        $id = $this->monitoring();
        DB::table('admissions')->insert(['id' => 2, 'patient_id' => 1, 'doctor_id' => 1, 'status' => 'discharged', 'discharge_date' => now()->subDay()]);
        $this->postJson('/api/clinical/follow-up-requests', ['admission_id' => 2, 'type' => 'lab', 'title' => 'Other stay', 'instructions' => 'Test'])->assertCreated();
        $this->getJson('/api/clinical/follow-up-requests?admission_id=1&type=monitoring')->assertOk()->assertJsonCount(1, 'requests.data')->assertJsonPath('requests.data.0.id', $id);
        $this->getJson('/api/clinical/follow-up-requests?admission_id=2&type=monitoring')->assertOk()->assertJsonCount(0, 'requests.data');
        $this->getJson('/api/clinical/follow-up-requests?admission_id=2')->assertOk()->assertJsonCount(1, 'requests.data');
        $this->asUser(3); $this->getJson('/api/clinical/follow-up-requests?admission_id=1')->assertOk()->assertJsonCount(0, 'requests.data');
    }

    public function test_unassigned_doctor_cannot_create_or_read_follow_up(): void
    {
        $id = $this->monitoring(); $this->asUser(3);
        $this->getJson('/api/clinical/follow-up-requests/'.$id.'/readings')->assertForbidden();
        $this->postJson('/api/clinical/follow-up-requests', ['admission_id' => 1, 'type' => 'lab', 'title' => 'Test', 'instructions' => 'Test'])->assertForbidden();
    }

    public function test_family_cannot_record_without_request_or_after_request_closed(): void
    {
        $id = $this->monitoring(); $this->asFamily();
        $this->postJson('/api/family/follow-up-requests/999/readings', $this->reading())->assertNotFound();
        $this->asUser(1); $this->patchJson('/api/clinical/follow-up-requests/'.$id.'/close')->assertOk();
        $this->asFamily(); $this->postJson('/api/family/follow-up-requests/'.$id.'/readings', $this->reading())->assertStatus(409);
        $this->assertDatabaseCount('follow_up_readings', 0);
    }

    public function test_bp_requires_second_value_and_rejects_future_time(): void
    {
        $id = $this->monitoring(); $this->asFamily();
        $this->postJson('/api/family/follow-up-requests/'.$id.'/readings', ['value' => 120, 'measured_at' => now()->toIso8601String()])->assertUnprocessable();
        $this->postJson('/api/family/follow-up-requests/'.$id.'/readings', [...$this->reading(), 'measured_at' => now()->addDay()->toIso8601String()])->assertUnprocessable();
    }

    public function test_home_readings_use_the_same_type_specific_validation(): void
    {
        $id=$this->monitoring(); $this->asFamily();
        $this->postJson('/api/family/follow-up-requests/'.$id.'/readings',[...$this->reading(),'value'=>1200])
            ->assertUnprocessable()->assertJsonValidationErrors('value');
        $this->postJson('/api/family/follow-up-requests/'.$id.'/readings',[...$this->reading(),'value'=>80,'secondary_value'=>120])
            ->assertUnprocessable()->assertJsonValidationErrors('secondary_value');
        $this->assertDatabaseCount('follow_up_readings',0);
    }

    public function test_request_is_hidden_before_discharge_and_cannot_be_used(): void
    {
        $id = $this->monitoring(); DB::table('admissions')->update(['status' => 'admitted', 'discharge_date' => null]); $this->asFamily();
        $this->getJson('/api/family/follow-up-requests')->assertOk()->assertJsonCount(0, 'requests.data');
        $this->postJson('/api/family/follow-up-requests/'.$id.'/readings', $this->reading())->assertForbidden();
    }

    public function test_patient_can_record_own_requested_readings(): void
    {
        $id = $this->monitoring(); $this->asUser(2);
        $this->postJson('/api/portal/follow-up-requests/'.$id.'/readings', $this->reading())->assertCreated()->assertJsonPath('reading.recorded_by', 2);
    }

    public function test_each_type_saves_its_own_details_and_ignores_unrelated_fields(): void
    {
        $this->asUser(1);
        $base = ['admission_id' => 1, 'title' => 'Synthetic request', 'instructions' => 'Synthetic instructions',
            'location' => 'Unused location', 'starts_on' => today()->toDateString(), 'ends_on' => today()->addDay()->toDateString(),
            'vital_type_id' => 1, 'unit' => 'mmHg', 'frequency' => 'Test frequency', 'dosage' => 'Test dose',
            'medication_duration' => 'Test duration', 'body_site' => 'Test body part', 'preparation' => 'Test preparation'];
        foreach (['medication', 'clinic', 'lab', 'imaging'] as $type) {
            $response = $this->postJson('/api/clinical/follow-up-requests', [...$base, 'type' => $type,
                'scheduled_at' => now()->addDay()->toIso8601String()])->assertCreated()
                ->assertJsonPath('request.starts_on', null)->assertJsonPath('request.ends_on', null)
                ->assertJsonPath('request.location', null)->assertJsonPath('request.vital_type_id', null);
            if ($type === 'medication') $response->assertJsonPath('request.dosage', 'Test dose')
                ->assertJsonPath('request.medication_duration', 'Test duration')->assertJsonPath('request.scheduled_at', null);
            else $response->assertJsonPath('request.dosage', null)->assertJsonPath('request.medication_duration', null)
                ->assertJsonPath('request.frequency', null);
            if ($type === 'imaging') $response->assertJsonPath('request.body_site', 'Test body part');
            else $response->assertJsonPath('request.body_site', null);
            if (in_array($type, ['lab', 'imaging'])) $response->assertJsonPath('request.preparation', 'Test preparation');
            else $response->assertJsonPath('request.preparation', null);
        }
        $this->asFamily();
        $list = $this->getJson('/api/family/follow-up-requests')->assertOk()->json('requests.data');
        $this->assertCount(4, $list);
        $image = collect($list)->firstWhere('type', 'imaging');
        $this->assertSame('Test body part', $image['body_site']);
        $this->assertSame('Test preparation', $image['preparation']);
        $this->postJson('/api/family/follow-up-requests/'.$image['id'].'/readings', $this->reading())->assertStatus(409);
    }

    public function test_monitoring_requires_a_valid_period_and_type_specific_details_are_required(): void
    {
        $this->asUser(1);
        $base = ['admission_id' => 1, 'title' => 'Synthetic', 'instructions' => 'Test'];
        $monitoring = [...$base, 'type' => 'monitoring', 'frequency' => 'Test', 'vital_type_id' => 1, 'unit' => 'mmHg'];
        $this->postJson('/api/clinical/follow-up-requests', $monitoring)->assertUnprocessable()->assertJsonValidationErrors(['starts_on', 'ends_on']);
        $this->postJson('/api/clinical/follow-up-requests', [...$monitoring, 'starts_on' => today()->toDateString(), 'ends_on' => today()->subDay()->toDateString()])
            ->assertUnprocessable()->assertJsonValidationErrors('ends_on');
        $this->postJson('/api/clinical/follow-up-requests', [...$base, 'type' => 'medication'])->assertUnprocessable()->assertJsonValidationErrors(['dosage', 'frequency']);
        $this->postJson('/api/clinical/follow-up-requests', [...$base, 'type' => 'clinic'])->assertUnprocessable()->assertJsonValidationErrors('scheduled_at');
        $this->postJson('/api/clinical/follow-up-requests', [...$base, 'type' => 'imaging'])->assertUnprocessable()->assertJsonValidationErrors('body_site');
        $this->postJson('/api/clinical/follow-up-requests', [...$base, 'type' => 'lab'])->assertCreated()->assertJsonPath('request.scheduled_at', null);
    }

    public function test_monitoring_outside_its_period_does_not_accept_readings(): void
    {
        $id = $this->monitoring();
        DB::table('follow_up_requests')->where('id', $id)->update(['starts_on' => today()->addDay(), 'ends_on' => today()->addDays(3)]);
        $this->asFamily();
        $this->postJson('/api/family/follow-up-requests/'.$id.'/readings', $this->reading())->assertStatus(409);
        DB::table('follow_up_requests')->where('id', $id)->update(['starts_on' => today()->subDays(3), 'ends_on' => today()->subDay()]);
        $this->postJson('/api/family/follow-up-requests/'.$id.'/readings', $this->reading())->assertStatus(409);
        $this->assertDatabaseCount('follow_up_readings', 0);
    }

    public function test_clinic_appointment_rejects_past_or_invalid_dates(): void
    {
        $this->asUser(1);
        $base = ['admission_id' => 1, 'title' => 'Synthetic appointment', 'instructions' => 'Test only', 'body_site' => 'Test body part'];
        foreach (['clinic'] as $type) {
            foreach (['not-a-date', '2027-02-30T10:00:00Z', now()->subDay()->toIso8601String(), ['invalid']] as $invalid) {
                $this->postJson('/api/clinical/follow-up-requests', [...$base, 'type' => $type, 'scheduled_at' => $invalid])
                    ->assertUnprocessable()->assertJsonValidationErrors('scheduled_at');
            }
        }
        $this->assertDatabaseCount('follow_up_requests', 0);
    }

    public function test_only_clinic_accepts_appointment_dates_and_today_has_no_clock_restriction(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2030-01-15 12:00:00', 'UTC'));
        $this->asUser(1);
        $base = ['admission_id' => 1, 'title' => 'Synthetic', 'instructions' => 'Test only', 'body_site' => 'Test body part'];
        foreach (['lab', 'imaging'] as $type) {
            foreach ([null, '', 'not-a-date', '2020-01-01T10:00:00Z', '2030-01-16T08:00:00Z'] as $ignored) {
                $this->postJson('/api/clinical/follow-up-requests', [...$base, 'type' => $type, 'scheduled_at' => $ignored])
                    ->assertCreated()->assertJsonPath('request.scheduled_at', null);
            }
        }
        $this->postJson('/api/clinical/follow-up-requests', [...$base, 'type' => 'clinic', 'scheduled_at' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors('scheduled_at');
        foreach (['2030-01-15T08:00:00Z', '2030-01-16T08:00:00Z'] as $valid) {
            $this->postJson('/api/clinical/follow-up-requests', [...$base, 'type' => 'clinic', 'scheduled_at' => $valid])->assertCreated();
        }
        $this->travelBack();
    }

    public function test_doctor_edits_all_five_types_and_patient_and_family_see_changes(): void
    {
        $base = ['admission_id' => 1, 'title' => 'Synthetic', 'instructions' => 'Original'];
        $types = [
            'medication' => ['dosage' => 'Test dose', 'frequency' => 'Test frequency', 'medication_duration' => 'Test duration'],
            'clinic' => ['scheduled_at' => now()->addDay()->toIso8601String()],
            'lab' => ['preparation' => 'Test preparation'],
            'imaging' => ['body_site' => 'Test body part', 'preparation' => 'Test preparation'],
            'monitoring' => ['vital_type_id' => 1, 'unit' => 'mmHg', 'frequency' => 'Test frequency',
                'starts_on' => today()->toDateString(), 'ends_on' => today()->addDays(3)->toDateString()],
        ];
        foreach ($types as $type => $details) {
            $this->asUser(1); $body = [...$base, ...$details, 'type' => $type];
            $id = $this->postJson('/api/clinical/follow-up-requests', $body)->assertCreated()->json('request.id');
            $this->getJson('/api/clinical/follow-up-requests/'.$id)->assertOk()->assertJsonPath('request.id', $id);
            $this->putJson('/api/clinical/follow-up-requests/'.$id, [...$body, 'title' => 'Edited '.$type, 'instructions' => 'Edited instructions'])
                ->assertOk()->assertJsonPath('request.instructions', 'Edited instructions');
            foreach ([2, 'family'] as $actor) {
                if ($actor === 'family') $this->asFamily(); else $this->asUser($actor);
                $path = $actor === 'family' ? '/api/family/follow-up-requests' : '/api/portal/follow-up-requests';
                $item = collect($this->getJson($path)->assertOk()->json('requests.data'))->firstWhere('id', $id);
                $this->assertSame('Edited '.$type, $item['title']);
                $this->assertSame('Edited instructions', $item['instructions']);
            }
        }
        $this->assertDatabaseCount('follow_up_requests', 5);
    }

    public function test_editing_monitoring_keeps_readings_and_prevents_reinterpreting_them(): void
    {
        $id = $this->monitoring(); $this->asFamily();
        $this->postJson('/api/family/follow-up-requests/'.$id.'/readings', $this->reading())->assertCreated();
        $this->asUser(1);
        $body = ['admission_id' => 1, 'type' => 'monitoring', 'title' => 'Edited monitoring', 'instructions' => 'Edited instructions',
            'frequency' => 'Updated frequency', 'vital_type_id' => 1, 'unit' => 'mmHg',
            'starts_on' => today()->toDateString(), 'ends_on' => today()->addDays(10)->toDateString()];
        $this->putJson('/api/clinical/follow-up-requests/'.$id, $body)->assertOk();
        $this->assertDatabaseCount('follow_up_readings', 1);
        $this->putJson('/api/clinical/follow-up-requests/'.$id, [...$body, 'unit' => 'Different unit'])->assertStatus(409);
        $this->putJson('/api/clinical/follow-up-requests/'.$id, [...$body, 'type' => 'lab'])->assertStatus(409);
        $this->assertDatabaseHas('follow_up_requests', ['id' => $id, 'type' => 'monitoring', 'unit' => 'mmHg']);
        $this->asFamily();
        $this->getJson('/api/family/follow-up-requests/'.$id.'/readings')->assertOk()->assertJsonCount(1, 'readings.data');
    }

    public function test_edits_require_doctor_access_and_cannot_move_the_patient_or_reopen_closed_requests(): void
    {
        $this->asUser(1);
        $body = ['admission_id' => 1, 'type' => 'lab', 'title' => 'Synthetic', 'instructions' => 'Test'];
        $id = $this->postJson('/api/clinical/follow-up-requests', $body)->assertCreated()->json('request.id');
        $path = '/api/clinical/follow-up-requests/'.$id;
        foreach ([3, 2] as $actor) {
            $this->asUser($actor); $this->getJson($path)->assertForbidden(); $this->putJson($path, $body)->assertForbidden();
        }
        $this->asFamily(); $this->putJson($path, $body)->assertForbidden();
        $this->asUser(1);
        $this->putJson($path, [...$body, 'admission_id' => 999])->assertUnprocessable();
        $this->putJson($path, [...$body, 'type' => 'clinic', 'scheduled_at' => 'invalid'])->assertUnprocessable();
        $this->assertDatabaseHas('follow_up_requests', ['id' => $id, 'type' => 'lab', 'title' => 'Synthetic']);
        $this->patchJson($path.'/close')->assertOk();
        $this->putJson($path, [...$body, 'instructions' => 'Corrected closed request', 'status' => 'active'])->assertOk()->assertJsonPath('request.status', 'closed');
        DB::table('admissions')->update(['status' => 'cancelled']);
        $this->putJson($path, $body)->assertStatus(409);
    }

    public function test_type_changes_clear_old_details_and_historical_dates_may_remain_unchanged(): void
    {
        $this->asUser(1);
        $body = ['admission_id' => 1, 'type' => 'clinic', 'title' => 'Synthetic', 'instructions' => 'Test', 'scheduled_at' => now()->addDay()->toIso8601String()];
        $id = $this->postJson('/api/clinical/follow-up-requests', $body)->assertCreated()->json('request.id');
        $past = now()->subDay()->startOfDay()->addHours(8);
        DB::table('follow_up_requests')->where('id', $id)->update(['scheduled_at' => $past]);
        $this->putJson('/api/clinical/follow-up-requests/'.$id, [...$body, 'scheduled_at' => $past->toIso8601String(), 'instructions' => 'Text corrected'])
            ->assertOk()->assertJsonPath('request.instructions', 'Text corrected');
        $this->putJson('/api/clinical/follow-up-requests/'.$id, [...$body, 'scheduled_at' => $past->copy()->subDay()->toIso8601String()])->assertUnprocessable();
        $this->putJson('/api/clinical/follow-up-requests/'.$id, [...$body, 'type' => 'imaging', 'body_site' => 'Test body part'])
            ->assertOk()->assertJsonPath('request.scheduled_at', null)->assertJsonPath('request.body_site', 'Test body part');
    }
}
