<?php

namespace Tests\Feature;

use App\Models\FamilyMember;
use App\Models\HospitalMedicationDose;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NursingWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']); DB::purge('sqlite');
        Schema::create('users', function (Blueprint $t) { $t->id(); $t->string('role'); $t->string('status'); $t->string('email'); $t->string('first_name')->default('Test'); $t->string('last_name')->default('User'); $t->softDeletes(); });
        Schema::create('patients', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('user_id')->nullable(); $t->string('first_name'); $t->string('last_name'); $t->string('medical_record_number'); $t->softDeletes(); });
        Schema::create('departments', function (Blueprint $t) { $t->id(); $t->string('name'); $t->boolean('is_active'); });
        Schema::create('rooms', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('department_id'); $t->string('room_number'); });
        Schema::create('admissions', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('patient_id'); $t->unsignedBigInteger('room_id'); $t->unsignedBigInteger('doctor_id'); $t->string('status'); $t->dateTime('admission_date'); $t->dateTime('discharge_date')->nullable(); });
        Schema::create('personal_access_tokens', function (Blueprint $t) { $t->id(); $t->morphs('tokenable'); $t->string('name'); $t->string('token', 64)->unique(); $t->text('abilities')->nullable(); $t->timestamp('last_used_at')->nullable(); $t->timestamp('expires_at')->nullable(); $t->timestamps(); });
        Schema::create('notifications', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('user_id'); $t->string('title'); $t->text('message'); $t->string('type'); $t->string('priority'); $t->timestamp('read_at')->nullable(); $t->timestamps(); });
        Schema::create('vital_types', function (Blueprint $t) { $t->id(); $t->string('code'); $t->string('label_en'); $t->string('label_ar'); $t->string('default_unit'); $t->boolean('is_primary'); $t->boolean('is_active'); $t->boolean('supports_secondary_value'); });
        Schema::create('care_tasks', fn (Blueprint $t) => $t->id());
        (require database_path('migrations/2026_11_28_185531_create_vital_signs_table.php'))->up();
        Schema::table('vital_signs', fn (Blueprint $t) => $t->unsignedBigInteger('vital_type_id')->nullable());
        (require database_path('migrations/2026_12_26_000008_create_family_code_access_tables.php'))->up();
        (require database_path('migrations/2026_12_26_000010_create_hospital_checklists_and_family_notifications.php'))->up();
        (require database_path('migrations/2026_12_26_000011_create_nurse_shifts_table.php'))->up();
        (require database_path('migrations/2026_12_26_000012_create_hospital_medication_orders.php'))->up();
        (require database_path('migrations/2026_12_26_000013_add_medication_form_details.php'))->up();
        (require database_path('migrations/2026_12_26_000014_make_medication_order_route_optional.php'))->up();
        (require database_path('migrations/2026_12_26_000016_add_nursing_rounds_to_vital_signs.php'))->up();
        foreach ([1 => 'doctor', 2 => 'nurse', 3 => 'patient', 4 => 'admin', 5 => 'nurse', 6 => 'doctor'] as $id => $role) DB::table('users')->insert(['id' => $id, 'role' => $role, 'status' => 'active', 'email' => 'user'.$id.'@example.test']);
        foreach ([1,2] as $id) {
            DB::table('departments')->insert(['id' => $id, 'name' => 'Department '.$id, 'is_active' => true]);
            DB::table('rooms')->insert(['id' => $id, 'department_id' => $id, 'room_number' => 'R'.$id]);
            DB::table('patients')->insert(['id' => $id, 'user_id' => $id === 1 ? 3 : null, 'first_name' => 'Fake', 'last_name' => 'Patient'.$id, 'medical_record_number' => 'TEST'.$id]);
            DB::table('admissions')->insert(['id' => $id, 'patient_id' => $id, 'room_id' => $id, 'doctor_id' => $id === 1 ? 1 : 6, 'status' => 'admitted', 'admission_date' => now()->subDay()]);
            DB::table('family_access_codes')->insert(['patient_id' => $id, 'code_hash' => hash('sha256', 'CODE'.$id), 'version' => 1, 'is_active' => true, 'created_by' => 4]);
            FamilyMember::create(['patient_id' => $id, 'name' => 'Family '.$id, 'normalized_name' => 'family '.$id, 'relationship' => 'sister', 'code_version' => 1, 'is_active' => true]);
        }
        DB::table('vital_types')->insert(['id' => 1, 'code' => 'blood_pressure', 'label_en' => 'BP', 'label_ar' => 'الضغط', 'default_unit' => 'mmHg', 'is_primary' => true, 'is_active' => true, 'supports_secondary_value' => true]);
        DB::table('nurse_shifts')->insert(['nurse_id' => 2, 'department_id' => 1, 'starts_at' => now()->subHour(), 'ends_at' => now()->addHours(2), 'is_active' => true, 'created_by' => 4]);
    }

    private function asUser(int $id): void { $user = User::findOrFail($id); $this->asToken($user->createToken('test', [$user->role])->plainTextToken); }
    private function asToken(string $token): void { app('auth')->forgetGuards(); $this->withHeaders(['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json']); }
    private function asFamily(int $id = 1): void { $this->asToken(FamilyMember::findOrFail($id)->createToken('test', ['family'])->plainTextToken); }
    private function dueDose(): int { return HospitalMedicationDose::create(['admission_id' => 1, 'ordered_by' => 1, 'medication_name' => 'TEST ONLY', 'dosage' => 'test dose', 'scheduled_at' => now()->subMinute(), 'status' => 'pending'])->id; }

    private function atNursingTime(string $time): void
    {
        $this->travelTo(\Carbon\Carbon::parse($time, 'Asia/Amman'));
        DB::table('nurse_shifts')->where('nurse_id', 2)->update(['starts_at' => now()->subHour(), 'ends_at' => now()->addHours(2)]);
        $this->asUser(2);
    }

    public function test_nurse_sees_only_patients_in_current_department_shift(): void
    {
        $this->asUser(2);
        $this->getJson('/api/nursing/patients')->assertOk()->assertJsonCount(1, 'admissions.data')->assertJsonPath('admissions.data.0.id', 1);
        $this->getJson('/api/nursing/admissions/2')->assertForbidden();
        DB::table('nurse_shifts')->update(['ends_at' => now()]);
        $this->getJson('/api/nursing/patients')->assertOk()->assertJsonCount(0, 'admissions.data');
        $this->getJson('/api/nursing/admissions/1')->assertForbidden();
    }

    public function test_nurse_workspace_search_and_pagination_keep_current_shift_scope(): void
    {
        $this->asUser(2);
        $this->getJson('/api/nursing/patients?q=Fake%20Patient1&per_page=1')->assertOk()
            ->assertJsonPath('admissions.total',1)->assertJsonPath('admissions.per_page',1)
            ->assertJsonPath('shifts.0.department.name','Department 1');
        $this->getJson('/api/nursing/patients?q=TEST2')->assertOk()->assertJsonPath('admissions.total',0);
        $this->getJson('/api/nursing/patients?per_page=101')->assertUnprocessable();
        $this->getJson('/api/nursing/patients?page=0')->assertUnprocessable();
        DB::table('nurse_shifts')->where('nurse_id',2)->update(['ends_at'=>now()]);
        $this->getJson('/api/nursing/patients')->assertOk()->assertJsonPath('admissions.total',0)->assertJsonCount(0,'shifts');
    }

    public function test_nurse_page_is_a_standalone_login_and_patient_workspace(): void
    {
        $this->get('/nurse')->assertOk()->assertSee('دخول الممرض')->assertSee('nurse-login-form',false)
            ->assertSee('nurse-section-medication',false)->assertSee('nurse-section-meals',false)->assertSee('nurse-section-vitals',false)
            ->assertDontSee('CareDemo@123')->assertDontSee('doctor-hospital-doses')->assertDontSee('shift-import-form');
        $this->asUser(1); $this->getJson('/api/nursing/patients')->assertForbidden();
        $this->asUser(3); $this->getJson('/api/nursing/patients')->assertForbidden();
    }

    public function test_doctor_dashboard_groups_own_patients_and_readmissions_do_not_duplicate_them(): void
    {
        foreach ([3,4,5] as $id) DB::table('patients')->insert(['id' => $id, 'first_name' => 'Fake', 'last_name' => 'Patient'.$id, 'medical_record_number' => 'TEST'.$id]);
        foreach ([
            [3,1,'discharged',now()->subDays(5)], [4,3,'discharged',now()->subDays(3)],
            [5,4,'discharged',now()->subDay()], [6,3,'discharged',now()], [7,5,'cancelled',null],
        ] as [$id,$patient,$status,$date]) DB::table('admissions')->insert(['id' => $id, 'patient_id' => $patient, 'doctor_id' => 1,
            'room_id' => 1, 'status' => $status, 'admission_date' => now()->subDays(10), 'discharge_date' => $date]);
        $this->asUser(1);
        $this->getJson('/api/clinical/doctor-dashboard')->assertOk()->assertJsonPath('hospital.total', 1)
            ->assertJsonPath('hospital.data.0.patient_id', 1)->assertJsonPath('discharged.total', 2)
            ->assertJsonPath('discharged.data.0.id', 6)->assertJsonPath('discharged.data.1.id', 5);
        $this->getJson('/api/clinical/doctor-dashboard?hospital_page=0')->assertUnprocessable();
        DB::table('admissions')->insert(['id' => 8, 'patient_id' => 3, 'doctor_id' => 1, 'room_id' => 1,
            'status' => 'admitted', 'admission_date' => now()]);
        $this->getJson('/api/clinical/doctor-dashboard')->assertOk()->assertJsonPath('hospital.total', 2)->assertJsonPath('discharged.total', 1);
        $this->asUser(2); $this->getJson('/api/clinical/doctor-dashboard')->assertForbidden();
    }

    public function test_doctor_opens_only_assigned_patient_files(): void
    {
        $this->asUser(1);
        $this->getJson('/api/clinical/admissions/1')->assertOk()->assertJsonPath('admission.patient.id', 1)->assertJsonPath('admission.room.room_number', 'R1');
        $this->getJson('/api/clinical/admissions/2')->assertForbidden();
        DB::table('admissions')->where('id', 1)->update(['status' => 'discharged', 'discharge_date' => now()]);
        $this->getJson('/api/clinical/admissions/1')->assertOk()->assertJsonPath('admission.status', 'discharged');
        $this->asUser(6); $this->getJson('/api/clinical/admissions/1')->assertForbidden();
    }

    public function test_doctor_orders_doses_and_other_doctor_cannot_order_for_patient(): void
    {
        $body = ['admission_id' => 1, 'medication_name' => 'TEST ONLY', 'dosage' => 'test dose', 'times' => [now()->addHour()->toIso8601String(), now()->addHours(2)->toIso8601String()]];
        $this->asUser(6); $this->postJson('/api/clinical/hospital-doses', $body)->assertForbidden();
        $this->asUser(1); $this->postJson('/api/clinical/hospital-doses', $body)->assertCreated()->assertJsonCount(2, 'doses');
        $this->postJson('/api/clinical/hospital-doses', $body)->assertStatus(409);
        $this->asUser(2); $this->getJson('/api/nursing/admissions/1')->assertOk()->assertJsonCount(2, 'doses.data');
        $this->postJson('/api/clinical/hospital-doses', $body)->assertForbidden();
    }

    public function test_dose_check_creates_one_history_event_and_notifications_for_linked_family(): void
    {
        $id = $this->dueDose(); $this->asUser(2);
        $this->patchJson('/api/nursing/doses/'.$id.'/check', ['status' => 'given'])->assertOk();
        $this->patchJson('/api/nursing/doses/'.$id.'/check', ['status' => 'given'])->assertStatus(409);
        $this->assertDatabaseCount('hospital_activities', 1); $this->assertDatabaseCount('family_notifications', 1);
        $this->assertDatabaseHas('family_notifications', ['family_member_id' => 1]);
        $this->assertDatabaseHas('notifications', ['user_id' => 3]);
        $this->asFamily(); $this->getJson('/api/family/hospital-history')->assertOk()->assertJsonPath('activities.data.0.type', 'medication_given');
        $this->getJson('/api/family/notifications')->assertOk()->assertJsonCount(1, 'notifications.data');
        $this->asFamily(2); $this->getJson('/api/family/hospital-history')->assertOk()->assertJsonCount(0, 'activities.data');
        $this->patchJson('/api/family/notifications/1/read')->assertForbidden();
    }

    public function test_check_identifies_the_exact_medication_and_scheduled_dose(): void
    {
        $first = $this->dueDose(); $second = $this->dueDose();
        HospitalMedicationDose::where('id', $first)->update(['scheduled_at' => now()->subHours(2)]);
        $dose = HospitalMedicationDose::findOrFail($first);
        $this->asUser(2);
        $this->patchJson('/api/nursing/doses/'.$first.'/check', ['status' => 'given'])->assertOk();
        $this->assertDatabaseHas('hospital_medication_doses', ['id' => $second, 'status' => 'pending']);
        $list = $this->getJson('/api/nursing/admissions/1')->assertOk()->json('doses.data');
        $recorded = collect($list)->firstWhere('id', $first);
        $this->assertSame('TEST ONLY', $recorded['medication_name']);
        $this->assertSame('test dose', $recorded['dosage']);
        $this->assertSame('given', $recorded['status']);
        $this->assertSame(2, $recorded['recorded_by']);
        $this->assertSame('Test', $recorded['recorder']['first_name']);
        $this->assertNotNull($recorded['recorded_at']);
        $this->assertNotNull($recorded['scheduled_at']);
        $this->asFamily();
        $message = $this->getJson('/api/family/hospital-history')->assertOk()->json('activities.data.0.message');
        $this->assertStringContainsString($dose->medication_name, $message);
        $this->assertStringContainsString($dose->scheduled_at->format('Y-m-d H:i P'), $message);
        $this->assertStringContainsString('#'.$first, $message);
    }

    public function test_future_dose_or_cancelled_order_cannot_be_checked(): void
    {
        $id = $this->dueDose(); DB::table('hospital_medication_doses')->update(['scheduled_at' => now()->addDay()]); $this->asUser(2);
        $this->patchJson('/api/nursing/doses/'.$id.'/check', ['status' => 'given'])->assertStatus(409);
        $this->asUser(1); $this->patchJson('/api/clinical/hospital-doses/'.$id.'/cancel')->assertOk();
        $this->asUser(2); $this->patchJson('/api/nursing/doses/'.$id.'/check', ['status' => 'given'])->assertStatus(409);
        $this->assertDatabaseCount('hospital_activities', 0);
    }

    public function test_meals_and_vitals_are_saved_and_visible_to_family(): void
    {
        $this->atNursingTime('2030-01-15 09:00:00');
        $this->postJson('/api/nursing/admissions/1/meals', ['meal' => 'breakfast', 'status' => 'eaten'])->assertCreated();
        $this->postJson('/api/nursing/admissions/1/meals', ['meal' => 'breakfast', 'status' => 'eaten'])->assertStatus(409);
        $this->postJson('/api/vital-signs', ['admission_id' => 1, 'vital_type_id' => 1, 'value' => 120, 'secondary_value' => 80, 'measured_at' => now()->toIso8601String()])->assertCreated();
        $this->assertDatabaseCount('family_notifications', 2);
        $this->asFamily(); $this->getJson('/api/family/hospital-history')->assertOk()->assertJsonCount(2, 'activities.data');
    }

    private function addVitalTypes(): void
    {
        foreach ([2=>['temperature',''],3=>['oxygen_saturation','%'],4=>['blood_glucose',''],5=>['heart_rate','bpm'],6=>['respiratory_rate','breaths/min']] as $id=>[$code,$unit]) {
            DB::table('vital_types')->insert(['id'=>$id,'code'=>$code,'label_en'=>$code,'label_ar'=>$code,'default_unit'=>$unit,
                'is_primary'=>true,'is_active'=>true,'supports_secondary_value'=>false]);
        }
    }

    public function test_vital_entry_limits_units_and_required_pressure_values_are_enforced(): void
    {
        $this->addVitalTypes(); $this->asUser(2);
        $base=['admission_id'=>1,'measured_at'=>now()->toIso8601String()];
        foreach ([
            [1,1200,80,'value'],[1,80,120,'secondary_value'],[1,120,null,'secondary_value'],
            [2,90,null,'value'],[3,101,null,'value'],[4,3000,null,'value'],[5,500,null,'value'],[6,200,null,'value'],
        ] as [$type,$value,$second,$error]) {
            $data=[...$base,'vital_type_id'=>$type,'value'=>$value];
            if ($second!==null) $data['secondary_value']=$second;
            $this->postJson('/api/vital-signs',$data)->assertUnprocessable()->assertJsonValidationErrors($error);
        }
        $this->postJson('/api/vital-signs',[...$base,'vital_type_id'=>2,'value'=>36.8,'unit'=>'°F'])->assertUnprocessable()->assertJsonValidationErrors('unit');
        $this->postJson('/api/vital-signs',[...$base,'vital_type_id'=>2,'value'=>36.8,'secondary_value'=>20])->assertUnprocessable()->assertJsonValidationErrors('secondary_value');
        $this->assertDatabaseCount('vital_signs',0); $this->assertDatabaseCount('hospital_activities',0); $this->assertDatabaseCount('family_notifications',0);
        $this->getJson('/api/vital-types')->assertOk()->assertJsonFragment(['unit'=>'°C'])->assertJsonFragment(['unit'=>'mg/dL']);
    }

    public function test_future_and_pre_admission_measurements_are_rejected_without_notifications(): void
    {
        $this->asUser(2);
        $base=['admission_id'=>1,'vital_type_id'=>1,'value'=>120,'secondary_value'=>80];
        foreach ([now()->addMinute()->toIso8601String(),now()->subDays(2)->toIso8601String(),'invalid-date'] as $time) {
            $this->postJson('/api/vital-signs',[...$base,'measured_at'=>$time])->assertUnprocessable()->assertJsonValidationErrors('measured_at');
        }
        $this->assertDatabaseCount('vital_signs',0); $this->assertDatabaseCount('notifications',0); $this->assertDatabaseCount('family_notifications',0);
    }

    public function test_saved_vital_remains_in_nurse_patient_and_linked_family_profiles(): void
    {
        $this->asUser(2);
        $id=$this->postJson('/api/vital-signs',['admission_id'=>1,'vital_type_id'=>1,'value'=>120,'secondary_value'=>80,'measured_at'=>now()->toIso8601String()])
            ->assertCreated()->json('vital_sign.id');
        $this->getJson('/api/nursing/admissions/1')->assertOk()->assertJsonPath('vitals.0.id',$id);
        $this->getJson('/api/vital-signs?admission_id=1')->assertOk()->assertJsonPath('vital_signs.data.0.id',$id);
        $this->asUser(3);
        $this->getJson('/api/portal/patients/1/vital-signs')->assertOk()->assertJsonPath('vital_signs.data.0.id',$id)
            ->assertJsonPath('vital_signs.data.0.vital_type','blood_pressure');
        $this->asFamily();
        $this->getJson('/api/family/patients/1/vital-signs')->assertOk()->assertJsonPath('vital_signs.data.0.id',$id)
            ->assertJsonPath('vital_signs.data.0.measurement_type.label_ar','الضغط');
        $message=$this->getJson('/api/family/notifications')->assertOk()->json('notifications.data.0.activity.message');
        $this->assertStringContainsString('120.000 / 80.000 mmHg',$message);
        $this->assertStringContainsString('وقت القياس',$message);
        $this->assertDatabaseCount('family_notifications',1); $this->assertDatabaseCount('notifications',1);
        $this->asFamily(2); $this->getJson('/api/family/patients/1/vital-signs')->assertForbidden();
    }

    public function test_values_inside_wide_entry_limits_save_with_canonical_units(): void
    {
        $this->addVitalTypes(); $this->asUser(2);
        foreach ([[2,41.5,'°C'],[3,70,'%'],[4,400,'mg/dL'],[5,180,'bpm'],[6,40,'breaths/min']] as [$type,$value,$unit]) {
            $this->postJson('/api/vital-signs',['admission_id'=>1,'vital_type_id'=>$type,'value'=>$value,'measured_at'=>now()->toIso8601String()])
                ->assertCreated()->assertJsonPath('vital_sign.unit',$unit);
        }
        $this->assertDatabaseCount('vital_signs',5);
    }

    public function test_two_main_rounds_then_any_number_of_extra_readings_are_saved(): void
    {
        $this->atNursingTime('2030-01-15 09:00:00');
        $body=['admission_id'=>1,'vital_type_id'=>1,'value'=>120,'secondary_value'=>80,'measured_at'=>now()->toIso8601String()];
        for ($number=1;$number<=12;$number++) {
            $expected=$number===1?'first':($number===2?'second':'extra');
            $this->postJson('/api/vital-signs',$body)->assertCreated()->assertJsonPath('vital_sign.nursing_round',$expected)
                ->assertJsonPath('vital_sign.nursing_shift_code','A')->assertJsonPath('vital_sign.nursing_shift_date','2030-01-15');
        }
        $this->assertDatabaseCount('vital_signs',12);
        $this->getJson('/api/nursing/admissions/1')->assertOk()->assertJsonPath('vital_rounds.types.0.first',true)
            ->assertJsonPath('vital_rounds.types.0.second',true)->assertJsonPath('vital_rounds.types.0.extra',10);
    }

    public function test_rounds_are_per_type_and_shared_between_nurses_in_the_same_patient_shift(): void
    {
        $this->addVitalTypes(); $this->atNursingTime('2030-01-15 09:00:00');
        DB::table('nurse_shifts')->insert(['nurse_id'=>5,'department_id'=>1,'starts_at'=>now()->subHour(),'ends_at'=>now()->addHours(2),'is_active'=>true,'created_by'=>4]);
        $body=['admission_id'=>1,'vital_type_id'=>1,'value'=>120,'secondary_value'=>80,'measured_at'=>now()->toIso8601String()];
        $this->postJson('/api/vital-signs',$body)->assertCreated()->assertJsonPath('vital_sign.nursing_round','first');
        $this->asUser(5);
        $this->postJson('/api/vital-signs',$body)->assertCreated()->assertJsonPath('vital_sign.nursing_round','second');
        unset($body['secondary_value']);
        $this->postJson('/api/vital-signs',[...$body,'vital_type_id'=>2,'value'=>36.8])->assertCreated()->assertJsonPath('vital_sign.nursing_round','first');
        $this->assertDatabaseCount('vital_signs',3);
    }

    public function test_extra_option_and_repeated_main_slot_never_overwrite_existing_readings(): void
    {
        $this->atNursingTime('2030-01-15 09:00:00');
        $body=['admission_id'=>1,'vital_type_id'=>1,'value'=>120,'secondary_value'=>80,'measured_at'=>now()->toIso8601String()];
        $this->postJson('/api/vital-signs',[...$body,'nursing_round'=>'extra','notes'=>'Additional test reading'])->assertCreated()->assertJsonPath('vital_sign.nursing_round','extra');
        $id=$this->postJson('/api/vital-signs',[...$body,'nursing_round'=>'first'])->assertCreated()->json('vital_sign.id');
        $this->postJson('/api/vital-signs',[...$body,'nursing_round'=>'first'])->assertCreated()->assertJsonPath('vital_sign.nursing_round','extra');
        $this->postJson('/api/vital-signs',$body)->assertCreated()->assertJsonPath('vital_sign.nursing_round','second');
        $this->assertDatabaseHas('vital_signs',['id'=>$id,'nursing_round'=>'first']);
        $this->assertDatabaseCount('vital_signs',4);
        $this->postJson('/api/vital-signs',[...$body,'nursing_round'=>'invalid'])->assertUnprocessable();
        $this->asUser(3);
        $this->getJson('/api/portal/patients/1/vital-signs')->assertOk()->assertJsonFragment(['nursing_round'=>'extra']);
    }

    public function test_night_rounds_cross_midnight_and_reset_in_the_next_shift(): void
    {
        foreach ([
            ['2030-01-15 23:30:00','C','2030-01-15','first'],
            ['2030-01-16 00:30:00','C','2030-01-15','second'],
            ['2030-01-16 07:00:00','A','2030-01-16','first'],
            ['2030-01-16 15:00:00','B','2030-01-16','first'],
        ] as [$time,$code,$date,$round]) {
            $this->atNursingTime($time);
            $this->postJson('/api/vital-signs',['admission_id'=>1,'vital_type_id'=>1,'value'=>120,'secondary_value'=>80,'measured_at'=>now()->toIso8601String()])
                ->assertCreated()->assertJsonPath('vital_sign.nursing_round',$round)->assertJsonPath('vital_sign.nursing_shift_code',$code)
                ->assertJsonPath('vital_sign.nursing_shift_date',$date);
        }
    }

    public function test_morning_shift_accepts_breakfast_and_lunch_but_rejects_dinner(): void
    {
        $this->atNursingTime('2030-01-15 09:00:00');
        $this->getJson('/api/nursing/admissions/1')->assertOk()->assertJsonPath('meal_context.code', 'A')
            ->assertJsonPath('meal_context.allowed_meals', ['breakfast','lunch']);
        foreach (['breakfast','lunch'] as $meal) $this->postJson('/api/nursing/admissions/1/meals', ['meal'=>$meal,'status'=>'eaten'])->assertCreated();
        foreach (['eaten','not_eaten'] as $status) $this->postJson('/api/nursing/admissions/1/meals', ['meal'=>'dinner','status'=>$status])->assertUnprocessable()->assertJsonValidationErrors('meal');
        $this->assertDatabaseCount('hospital_meals', 2);
        $this->assertDatabaseCount('hospital_activities', 2);
        $this->postJson('/api/nursing/admissions/1/meals', ['meal'=>'breakfast','status'=>'eaten'])->assertStatus(409);
    }

    public function test_evening_shift_accepts_only_dinner_and_recorded_meals_remain_visible(): void
    {
        $this->atNursingTime('2030-01-15 09:00:00');
        $this->postJson('/api/nursing/admissions/1/meals', ['meal'=>'breakfast','status'=>'eaten'])->assertCreated();
        $this->atNursingTime('2030-01-15 16:00:00');
        foreach (['breakfast','lunch'] as $meal) $this->postJson('/api/nursing/admissions/1/meals', ['meal'=>$meal,'status'=>'not_eaten'])->assertUnprocessable();
        $this->postJson('/api/nursing/admissions/1/meals', ['meal'=>'dinner','status'=>'not_eaten'])->assertCreated();
        $this->getJson('/api/nursing/admissions/1')->assertOk()->assertJsonPath('meal_context.code', 'B')
            ->assertJsonPath('meal_context.allowed_meals', ['dinner'])->assertJsonCount(2, 'meals');
    }

    public function test_night_shift_rejects_all_meals_without_notifications_or_writes(): void
    {
        $this->atNursingTime('2030-01-15 23:30:00');
        foreach (['breakfast','lunch','dinner'] as $meal) {
            foreach (['eaten','not_eaten'] as $status) $this->postJson('/api/nursing/admissions/1/meals', ['meal'=>$meal,'status'=>$status])->assertUnprocessable();
        }
        $this->assertDatabaseCount('hospital_meals', 0); $this->assertDatabaseCount('hospital_activities', 0);
        $this->assertDatabaseCount('family_notifications', 0);
    }

    public function test_meal_shift_boundaries_use_hospital_time_and_change_after_midnight(): void
    {
        foreach (['06:59:59'=>'C','07:00:00'=>'A','14:59:59'=>'A','15:00:00'=>'B','22:59:59'=>'B','23:00:00'=>'C'] as $time=>$code) {
            $this->atNursingTime('2030-01-15 '.$time);
            $this->getJson('/api/nursing/admissions/1')->assertOk()->assertJsonPath('meal_context.code',$code);
        }
        DB::table('hospital_meals')->insert(['admission_id'=>1,'meal_date'=>'2030-01-15','meal'=>'dinner','status'=>'eaten','recorded_by'=>2,'recorded_at'=>now()]);
        $this->atNursingTime('2030-01-16 00:30:00');
        $this->getJson('/api/nursing/admissions/1')->assertOk()->assertJsonPath('meal_context.meal_date','2030-01-16')
            ->assertJsonPath('meal_context.code','C')->assertJsonPath('meal_context.allowed_meals',[])->assertJsonCount(0,'meals');
        DB::table('nurse_shifts')->update(['ends_at'=>now()]);
        $this->postJson('/api/nursing/admissions/1/meals',['meal'=>'breakfast','status'=>'eaten'])->assertForbidden();
    }

    public function test_admin_import_is_atomic_and_idempotent_and_rejects_overlap(): void
    {
        $this->asUser(4);
        $csv = "nurse_email,department_id,starts_at,ends_at\nuser5@example.test,1,2027-01-01 08:00:00,2027-01-01 16:00:00\n";
        $this->post('/api/nurse-shifts/import', ['file' => UploadedFile::fake()->createWithContent('shifts.csv', $csv)])->assertCreated();
        $this->post('/api/nurse-shifts/import', ['file' => UploadedFile::fake()->createWithContent('shifts.csv', $csv)])->assertCreated();
        $this->assertDatabaseCount('nurse_shifts', 2);
        $bad = "nurse_email,department_id,starts_at,ends_at\nuser5@example.test,1,2027-01-02 08:00:00,2027-01-02 16:00:00\nmissing@example.test,1,2027-01-03 08:00:00,2027-01-03 16:00:00\n";
        $this->post('/api/nurse-shifts/import', ['file' => UploadedFile::fake()->createWithContent('bad.csv', $bad)])->assertUnprocessable();
        $this->assertDatabaseCount('nurse_shifts', 2);
        $this->postJson('/api/nurse-shifts', ['nurse_id' => 5, 'department_id' => 2, 'starts_at' => '2027-01-01 12:00:00', 'ends_at' => '2027-01-01 20:00:00'])->assertUnprocessable();
    }

    public function test_real_xlsx_shared_strings_and_excel_dates_can_be_imported(): void
    {
        $this->asUser(4);
        $path = tempnam(sys_get_temp_dir(), 'wisal_xlsx_');
        $zip = new \ZipArchive(); $zip->open($path, \ZipArchive::OVERWRITE);
        $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $zip->addFromString('xl/workbook.xml', '<workbook xmlns="'.$ns.'"><workbookPr date1904="0"/></workbook>');
        $zip->addFromString('xl/sharedStrings.xml', '<sst xmlns="'.$ns.'"><si><t>nurse_email</t></si><si><t>user5@example.test</t></si></sst>');
        $start = \Carbon\Carbon::parse('1899-12-30')->diffInDays(\Carbon\Carbon::parse('2027-02-01')) + 8 / 24;
        $end = $start + 8 / 24;
        $zip->addFromString('xl/worksheets/sheet1.xml', '<worksheet xmlns="'.$ns.'"><sheetData><row r="1">'
            .'<c r="A1" t="s"><v>0</v></c><c r="B1" t="inlineStr"><is><t>department_id</t></is></c><c r="C1" t="inlineStr"><is><t>starts_at</t></is></c><c r="D1" t="inlineStr"><is><t>ends_at</t></is></c></row>'
            .'<row r="2"><c r="A2" t="s"><v>1</v></c><c r="B2"><v>1</v></c><c r="C2"><v>'.$start.'</v></c><c r="D2"><v>'.$end.'</v></c></row></sheetData></worksheet>');
        $zip->close();
        try {
            $this->post('/api/nurse-shifts/import', ['file' => new UploadedFile($path, 'shifts.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true)])->assertCreated();
            $this->assertDatabaseHas('nurse_shifts', ['nurse_id' => 5, 'starts_at' => '2027-02-01 08:00:00', 'ends_at' => '2027-02-01 16:00:00']);
        } finally { if (file_exists($path)) unlink($path); }
    }

    private function prescription(): array
    {
        return ['admission_id' => 1, 'medication_name' => 'TEST ONLY', 'strength' => 10, 'strength_unit' => 'test-unit',
            'quantity_per_dose' => 1, 'dose_unit' => 'test tablet', 'administration_route' => 'test route',
            'times_per_day' => 2, 'daily_times' => ['08:00', '20:00'],
            'starts_on' => now('Asia/Amman')->addDay()->toDateString(), 'ends_on' => now('Asia/Amman')->addDays(3)->toDateString(), 'timezone' => 'Asia/Amman'];
    }

    public function test_prescription_preview_generates_times_without_saving(): void
    {
        $this->asUser(1); $body = $this->prescription();
        $result = $this->postJson('/api/clinical/medication-orders/preview', $body)->assertOk()->assertJsonPath('count', 6);
        $this->assertSame($body['starts_on'].' 08:00', $result->json('schedule.0.local_time'));
        $this->assertSame(\Carbon\Carbon::parse($body['starts_on'].' 08:00', 'Asia/Amman')->utc()->toIso8601String(), $result->json('schedule.0.scheduled_at'));
        $this->assertDatabaseCount('hospital_medication_orders', 0); $this->assertDatabaseCount('hospital_medication_doses', 0);
    }

    public function test_confirmed_order_creates_all_doses_once_and_nurse_can_see_them(): void
    {
        $this->asUser(1); $body = [...$this->prescription(), 'confirmed' => true];
        $this->postJson('/api/clinical/medication-orders', $body)->assertCreated()->assertJsonPath('dose_count', 6);
        $this->postJson('/api/clinical/medication-orders', $body)->assertStatus(409);
        $this->assertDatabaseCount('hospital_medication_orders', 1); $this->assertDatabaseCount('hospital_medication_doses', 6);
        $this->asUser(2); $this->getJson('/api/nursing/admissions/1')->assertOk()->assertJsonCount(6, 'doses.data');
    }

    public function test_prescription_requires_confirmation_and_explicit_unique_times(): void
    {
        $this->asUser(1); $body = $this->prescription();
        $this->postJson('/api/clinical/medication-orders', $body)->assertUnprocessable();
        $this->postJson('/api/clinical/medication-orders/preview', [...$body, 'daily_times' => ['08:00']])->assertUnprocessable();
        $this->postJson('/api/clinical/medication-orders/preview', [...$body, 'daily_times' => ['08:00', '08:00']])->assertUnprocessable();
        $this->assertDatabaseCount('hospital_medication_doses', 0);
    }

    public function test_prescription_denies_other_doctor_and_rejects_past_or_excessive_schedule(): void
    {
        $body = $this->prescription(); $this->asUser(6);
        $this->postJson('/api/clinical/medication-orders/preview', $body)->assertForbidden();
        $this->asUser(1);
        $this->postJson('/api/clinical/medication-orders/preview', [...$body, 'starts_on' => now()->subDay()->toDateString()])->assertUnprocessable();
        $this->postJson('/api/clinical/medication-orders/preview', [...$body, 'ends_on' => now()->addDays(100)->toDateString()])->assertUnprocessable();
    }

    public function test_medication_forms_provide_dropdown_choices(): void
    {
        $this->asUser(1);
        $this->getJson('/api/clinical/medication-forms')->assertOk()->assertJsonPath('forms.iv.routes.0', 'تسريب وريدي')
            ->assertJsonPath('forms.topical.label', 'كريم / مرهم / دهون موضعية');
    }

    public function test_topical_order_uses_description_and_site_instead_of_tablet_quantity(): void
    {
        $this->asUser(1); $body = $this->prescription();
        unset($body['quantity_per_dose'], $body['dose_unit'], $body['strength'], $body['strength_unit']);
        $body = [...$body, 'form_type' => 'topical', 'administration_route' => 'موضعي', 'dose_description' => 'Synthetic application instruction', 'application_site' => 'Test site', 'confirmed' => true];
        $this->postJson('/api/clinical/medication-orders', $body)->assertCreated()->assertJsonPath('order.quantity_per_dose', null)->assertJsonPath('order.form_type', 'topical');
        $dose = HospitalMedicationDose::first();
        $this->assertStringContainsString('Test site', $dose->instructions);
        $this->assertStringContainsString('Synthetic application instruction', $dose->instructions);
    }

    public function test_iv_order_requires_explicit_volume_and_duration_and_preserves_them(): void
    {
        $this->asUser(1);
        $body = [...$this->prescription(), 'form_type' => 'iv', 'dose_unit' => 'mg', 'administration_route' => 'تسريب وريدي'];
        $this->postJson('/api/clinical/medication-orders/preview', $body)->assertUnprocessable()->assertJsonValidationErrors(['infusion_volume_ml', 'infusion_duration_minutes']);
        $body = [...$body, 'infusion_volume_ml' => 10, 'infusion_duration_minutes' => 5, 'confirmed' => true];
        $this->postJson('/api/clinical/medication-orders', $body)->assertCreated();
        $this->assertStringContainsString('10 ml', HospitalMedicationDose::first()->instructions);
        $this->assertStringContainsString('5 دقيقة', HospitalMedicationDose::first()->instructions);
    }

    public function test_suppository_and_drops_reject_incompatible_units_or_missing_site(): void
    {
        $this->asUser(1);
        $body = [...$this->prescription(), 'form_type' => 'suppository', 'dose_unit' => 'حبة', 'administration_route' => 'شرجي'];
        $this->postJson('/api/clinical/medication-orders/preview', $body)->assertUnprocessable()->assertJsonValidationErrors('dose_unit');
        $this->postJson('/api/clinical/medication-orders/preview', [...$body, 'dose_unit' => 'تحميلة'])->assertOk();
        $this->postJson('/api/clinical/medication-orders/preview', [...$body, 'form_type' => 'drops', 'dose_unit' => 'قطرة', 'administration_route' => 'العين'])->assertUnprocessable()->assertJsonValidationErrors('application_site');
    }

    public function test_each_medication_form_accepts_its_explicit_details(): void
    {
        $this->asUser(1);
        foreach (\App\Services\MedicationForms::all() as $type => $config) {
            $body = [...$this->prescription(), 'form_type' => $type, 'dose_unit' => $config['units'][0] ?? '', 'administration_route' => $config['routes'][0] ?? 'Test route'];
            if (in_array($type, ['topical', 'other'], true)) { unset($body['quantity_per_dose'], $body['dose_unit'], $body['strength'], $body['strength_unit']); $body['dose_description'] = 'Synthetic instruction'; }
            if (in_array($type, ['topical', 'drops'], true)) $body['application_site'] = 'Test site';
            if ($type === 'iv') { $body['infusion_volume_ml'] = 10; $body['infusion_duration_minutes'] = 5; }
            $this->postJson('/api/clinical/medication-orders/preview', $body)->assertOk()->assertJsonPath('count', 6);
        }
        $this->assertDatabaseCount('hospital_medication_orders', 0);
    }

    public function test_all_forms_save_without_concentration_or_route_fields(): void
    {
        $this->asUser(1);
        foreach (\App\Services\MedicationForms::all() as $type => $config) {
            $body = [...$this->prescription(), 'form_type' => $type, 'medication_name' => 'Synthetic '.$type,
                'dose_unit' => $config['units'][0] ?? '', 'confirmed' => true];
            unset($body['strength'], $body['strength_unit'], $body['administration_route']);
            if (in_array($type, ['topical', 'other'], true)) {
                unset($body['quantity_per_dose'], $body['dose_unit']);
                $body['dose_description'] = 'Synthetic quantity';
            }
            if (in_array($type, ['topical', 'drops'], true)) $body['application_site'] = 'Test site';
            if ($type === 'iv') { $body['infusion_volume_ml'] = 10; $body['infusion_duration_minutes'] = 5; }
            $this->postJson('/api/clinical/medication-orders', $body)->assertCreated()
                ->assertJsonPath('order.strength', null)->assertJsonPath('order.administration_route', null);
        }
        $this->assertDatabaseCount('hospital_medication_orders', 10);
        $this->assertDatabaseCount('hospital_medication_doses', 60);
    }

    public function test_order_dates_reject_invalid_past_reversed_and_excessive_ranges(): void
    {
        $this->asUser(1); $body = $this->prescription();
        foreach ([
            ['starts_on' => '2026-02-30'], ['ends_on' => 'not-a-date'],
            ['starts_on' => now()->subDay()->toDateString()],
            ['ends_on' => now()->toDateString()],
            ['ends_on' => now()->addDays(100)->toDateString()],
        ] as $change) {
            $this->postJson('/api/clinical/medication-orders', [...$body, ...$change, 'confirmed' => true])->assertUnprocessable();
        }
        $this->assertDatabaseCount('hospital_medication_orders', 0);
    }

    public function test_today_accepts_an_earlier_clock_time_when_creating_or_editing_an_order(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2030-01-15 12:00:00', 'UTC'));
        $this->asUser(1);
        $body = [...$this->prescription(), 'starts_on' => '2030-01-15', 'ends_on' => '2030-01-15',
            'timezone' => 'UTC', 'daily_times' => ['08:00', '20:00'], 'confirmed' => true];
        $this->postJson('/api/clinical/medication-orders/preview', $body)->assertOk()
            ->assertJsonPath('count', 2)->assertJsonPath('schedule.0.local_time', '2030-01-15 08:00');
        $id = $this->postJson('/api/clinical/medication-orders', $body)->assertCreated()->json('order.id');
        $this->putJson('/api/clinical/medication-orders/'.$id, [...$body, 'daily_times' => ['07:00', '19:00']])
            ->assertOk()->assertJsonPath('dose_count', 2);
        $this->assertSame(2, HospitalMedicationDose::where('status', 'pending')->count());
        $this->assertSame(2, HospitalMedicationDose::where('status', 'cancelled')->count());
        $this->postJson('/api/clinical/medication-orders/preview', [...$body, 'starts_on' => '2030-01-14'])
            ->assertUnprocessable()->assertJsonValidationErrors('starts_on');
        $this->travelBack();
    }

    public function test_edit_order_preserves_recorded_doses_and_clears_old_type_fields(): void
    {
        $this->asUser(1);
        $body = [...$this->prescription(), 'confirmed' => true];
        $id = $this->postJson('/api/clinical/medication-orders', $body)->assertCreated()->json('order.id');
        $dose = HospitalMedicationDose::first();
        $dose->update(['status' => 'given', 'recorded_by' => 2, 'recorded_at' => now()]);
        $this->getJson('/api/clinical/admissions/1/medication-orders')->assertOk()->assertJsonCount(1, 'orders.data');
        $this->getJson('/api/clinical/medication-orders/'.$id)->assertOk()->assertJsonPath('order.id', $id);
        $updated = [...$body, 'medication_name' => 'Synthetic topical', 'form_type' => 'topical',
            'dose_description' => 'Test application', 'application_site' => 'Test site'];
        unset($updated['quantity_per_dose'], $updated['dose_unit'], $updated['strength'], $updated['strength_unit'], $updated['administration_route']);
        $this->putJson('/api/clinical/medication-orders/'.$id, $updated)->assertOk()
            ->assertJsonPath('order.quantity_per_dose', null)->assertJsonPath('order.strength', null)
            ->assertJsonPath('order.administration_route', null)->assertJsonPath('dose_count', 6);
        $this->assertDatabaseHas('hospital_medication_doses', ['id' => $dose->id, 'status' => 'given', 'medication_name' => 'TEST ONLY', 'recorded_by' => 2]);
        $this->assertSame(5, HospitalMedicationDose::where('status', 'cancelled')->count());
        $this->assertSame(6, HospitalMedicationDose::where('status', 'pending')->where('medication_name', 'Synthetic topical')->count());
    }

    public function test_edit_order_is_authorized_and_failed_edits_do_not_cancel_doses(): void
    {
        $this->asUser(1); $body = [...$this->prescription(), 'confirmed' => true];
        $id = $this->postJson('/api/clinical/medication-orders', $body)->assertCreated()->json('order.id');
        $this->asUser(6);
        $this->putJson('/api/clinical/medication-orders/'.$id, $body)->assertForbidden();
        $this->getJson('/api/clinical/medication-orders/'.$id)->assertForbidden();
        $this->getJson('/api/clinical/admissions/1/medication-orders')->assertForbidden();
        $this->asUser(2); $this->putJson('/api/clinical/medication-orders/'.$id, $body)->assertForbidden();
        $this->asUser(1);
        $this->putJson('/api/clinical/medication-orders/'.$id, [...$body, 'admission_id' => 2])->assertUnprocessable();
        $this->putJson('/api/clinical/medication-orders/'.$id, [...$body, 'confirmed' => false])->assertUnprocessable();
        $this->putJson('/api/clinical/medication-orders/'.$id, [...$body, 'starts_on' => now()->subDay()->toDateString()])->assertUnprocessable();
        $duplicate = $this->postJson('/api/clinical/medication-orders', [...$body, 'medication_name' => 'Another synthetic'])->assertCreated()->json('order.id');
        $this->putJson('/api/clinical/medication-orders/'.$duplicate, $body)->assertStatus(409);
        $this->assertSame(12, HospitalMedicationDose::where('status', 'pending')->count());
        $this->assertSame(0, HospitalMedicationDose::where('status', 'cancelled')->count());
        DB::table('admissions')->where('id', 1)->update(['status' => 'discharged']);
        $this->putJson('/api/clinical/medication-orders/'.$id, $body)->assertStatus(409);
    }
}
