<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DoctorWorkspaceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']); DB::purge('sqlite');
        Schema::create('users', function (Blueprint $t) { $t->id(); $t->string('role'); $t->string('status'); $t->string('first_name'); $t->string('last_name'); $t->softDeletes(); });
        Schema::create('patients', function (Blueprint $t) { $t->id(); $t->string('first_name'); $t->string('last_name'); $t->string('medical_record_number'); $t->softDeletes(); });
        Schema::create('rooms', function (Blueprint $t) { $t->id(); $t->string('room_number'); });
        Schema::create('admissions', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('doctor_id'); $t->unsignedBigInteger('patient_id'); $t->unsignedBigInteger('room_id')->nullable(); $t->string('status'); $t->dateTime('admission_date'); $t->dateTime('discharge_date')->nullable(); });
        Schema::create('vital_types', function (Blueprint $t) { $t->id(); $t->string('code'); $t->string('label_ar'); });
        Schema::create('family_members', function (Blueprint $t) { $t->id(); $t->string('name'); });
        Schema::create('personal_access_tokens', function (Blueprint $t) { $t->id(); $t->morphs('tokenable'); $t->string('name'); $t->string('token',64)->unique(); $t->text('abilities')->nullable(); $t->timestamp('last_used_at')->nullable(); $t->timestamp('expires_at')->nullable(); $t->timestamps(); });
        Schema::create('hospital_medication_doses', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('admission_id'); $t->string('medication_name'); $t->string('dosage'); $t->string('status'); $t->dateTime('scheduled_at'); });
        Schema::create('care_tasks', fn (Blueprint $t) => $t->id());
        (require database_path('migrations/2026_12_26_000009_create_follow_up_requests_and_readings.php'))->up();
        (require database_path('migrations/2026_11_28_185531_create_vital_signs_table.php'))->up();
        Schema::table('vital_signs', fn (Blueprint $t) => $t->unsignedBigInteger('vital_type_id')->nullable());
        DB::table('vital_types')->insert(['id'=>1,'code'=>'test','label_ar'=>'قياس تجريبي']);
        foreach ([1=>'doctor',2=>'doctor',3=>'patient',4=>'nurse'] as $id=>$role) DB::table('users')->insert(['id'=>$id,'role'=>$role,'status'=>'active','first_name'=>'Test','last_name'=>'User']);
        foreach ([1,2,3] as $id) {
            DB::table('patients')->insert(['id'=>$id,'first_name'=>'Patient'.$id,'last_name'=>'Example','medical_record_number'=>'MRN-'.$id]);
            DB::table('admissions')->insert(['id'=>$id,'doctor_id'=>$id===3 ? 2:1,'patient_id'=>$id,'status'=>$id===2?'discharged':'admitted','admission_date'=>now()->subDay(),'discharge_date'=>$id===2?now():null]);
            DB::table('follow_up_requests')->insert(['id'=>$id,'admission_id'=>$id,'doctor_id'=>$id===3?2:1,'type'=>$id===1?'clinic':'monitoring','title'=>'Synthetic '.$id,'instructions'=>'Test only','frequency'=>'Test','vital_type_id'=>1,'unit'=>'test-unit','status'=>'active','scheduled_at'=>now()->startOfDay()->addHours(10),'created_at'=>now(),'updated_at'=>now()]);
            DB::table('hospital_medication_doses')->insert(['id'=>$id,'admission_id'=>$id,'medication_name'=>'Test medication','dosage'=>'Test amount','status'=>'pending','scheduled_at'=>now()->subHour()]);
        }
        DB::table('family_members')->insert(['id'=>1,'name'=>'Test family']);
        foreach ([2,3] as $id) DB::table('follow_up_readings')->insert(['follow_up_request_id'=>$id,'family_member_id'=>1,'value'=>10,'unit'=>'test-unit','measured_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        foreach ([1,3] as $id) DB::table('vital_signs')->insert(['admission_id'=>$id,'recorded_by'=>4,'vital_type'=>'test','vital_type_id'=>1,'value'=>20,'unit'=>'test-unit','measured_at'=>now()]);
        $this->asUser(1);
    }

    private function asUser(int $id): void
    {
        app('auth')->forgetGuards(); $user=User::findOrFail($id);
        $this->withHeaders(['Accept'=>'application/json','Authorization'=>'Bearer '.$user->createToken('test',[$user->role])->plainTextToken]);
    }

    public function test_overview_counts_and_queues_include_only_assigned_patients(): void
    {
        $this->getJson('/api/clinical/doctor-workspace/overview')->assertOk()->assertJsonPath('stats.hospital',1)
            ->assertJsonPath('stats.discharged',1)->assertJsonPath('stats.active_requests',2)->assertJsonPath('stats.today_clinics',1)
            ->assertJsonPath('stats.due_doses',1)->assertJsonCount(1,'due_doses')->assertJsonPath('due_doses.0.admission_id',1);
    }

    public function test_request_and_appointment_queues_filter_and_paginate_without_other_doctor_data(): void
    {
        $this->getJson('/api/clinical/doctor-workspace/queue?view=requests')->assertOk()->assertJsonPath('items.total',2);
        $this->getJson('/api/clinical/doctor-workspace/queue?view=appointments')->assertOk()->assertJsonCount(1,'items.data')->assertJsonPath('items.data.0.admission_id',1);
        $this->getJson('/api/clinical/doctor-workspace/queue?view=requests&type=monitoring&q=MRN-2')->assertOk()->assertJsonPath('items.total',1)->assertJsonPath('items.data.0.admission_id',2);
        $this->getJson('/api/clinical/doctor-workspace/queue?view=requests&status=closed')->assertOk()->assertJsonPath('items.total',0);
        $this->getJson('/api/clinical/doctor-workspace/queue?view=requests&date_from=2030-02-02&date_to=2030-01-01')->assertUnprocessable();
        $this->getJson('/api/clinical/doctor-workspace/queue?view=unknown')->assertUnprocessable();
    }

    public function test_global_readings_show_source_author_and_patient_with_correct_scope(): void
    {
        $this->getJson('/api/clinical/doctor-workspace/readings?source=home')->assertOk()->assertJsonPath('items.total',1)
            ->assertJsonPath('items.data.0.admission_id',2)->assertJsonPath('items.data.0.author','Test family');
        $this->getJson('/api/clinical/doctor-workspace/readings?source=hospital')->assertOk()->assertJsonPath('items.total',1)
            ->assertJsonPath('items.data.0.admission_id',1)->assertJsonPath('items.data.0.author','Test User');
        $this->getJson('/api/clinical/doctor-workspace/readings?source=home&q=MRN-3')->assertOk()->assertJsonPath('items.total',0);
    }

    public function test_patient_search_and_stay_history_stay_inside_doctor_scope(): void
    {
        $this->getJson('/api/clinical/doctor-dashboard?q=Patient1%20Example')->assertOk()->assertJsonPath('hospital.total',1)->assertJsonPath('discharged.total',0);
        $this->getJson('/api/clinical/doctor-dashboard?q=MRN-3')->assertOk()->assertJsonPath('hospital.total',0);
        $this->getJson('/api/clinical/admissions/1')->assertOk()->assertJsonCount(1,'stays')->assertJsonPath('stays.0.id',1);
        foreach ([3,4] as $role) {
            $this->asUser($role);
            $this->getJson('/api/clinical/doctor-workspace/overview')->assertForbidden();
            $this->getJson('/api/clinical/doctor-workspace/queue?view=requests')->assertForbidden();
            $this->getJson('/api/clinical/doctor-workspace/readings?source=home')->assertForbidden();
        }
    }

    public function test_doctor_page_is_a_standalone_login_shell_without_demo_credentials(): void
    {
        $this->get('/doctor')->assertOk()->assertSee('دخول الطبيب')->assertSee('مواعيد العيادات')->assertSee('doctor-login-form',false)
            ->assertDontSee('CareDemo@123')->assertDontSee('doctor.care.1798302923');
    }
}
