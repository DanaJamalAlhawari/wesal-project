<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FamilyAccessTest extends TestCase
{
    private string $adminToken;
    private string $code;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('role'); $t->string('status'); $t->softDeletes();
        });
        Schema::create('patients', function (Blueprint $t) {
            $t->id(); $t->string('first_name'); $t->string('last_name');
            $t->unsignedBigInteger('user_id')->nullable();
            $t->date('date_of_birth')->nullable(); $t->string('gender')->nullable(); $t->softDeletes();
        });
        Schema::create('personal_access_tokens', function (Blueprint $t) {
            $t->id(); $t->morphs('tokenable'); $t->string('name'); $t->string('token', 64)->unique();
            $t->text('abilities')->nullable(); $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at')->nullable(); $t->timestamps();
        });
        // Exercise the actual new migration against the isolated SQLite schema.
        (require database_path('migrations/2026_12_26_000008_create_family_code_access_tables.php'))->up();
        DB::table('users')->insert(['id' => 1, 'role' => 'admin', 'status' => 'active']);
        DB::table('patients')->insert([
            ['id' => 1, 'first_name' => 'Fake', 'last_name' => 'One'],
            ['id' => 2, 'first_name' => 'Other', 'last_name' => 'Patient'],
        ]);
        $this->adminToken = User::findOrFail(1)->createToken('test', ['admin'])->plainTextToken;
        $this->asToken($this->adminToken);
        $this->code = $this->postJson('/api/patients/1/family-code')->assertOk()->json('code');
        $this->asToken('');
    }

    private function asToken(string $token): void
    {
        app('auth')->forgetGuards();
        $this->withHeaders(['Authorization' => $token ? 'Bearer '.$token : '', 'Accept' => 'application/json']);
    }

    private function join(array $changes = [])
    {
        return $this->postJson('/api/family/join', array_replace([
            'name' => 'Test Relative', 'code' => $this->code, 'relationship' => 'sister',
        ], $changes));
    }

    public function test_dropdown_has_other_and_other_requires_description(): void
    {
        $response = $this->getJson('/api/family/relationships')->assertOk();
        $this->assertContains('other', array_column($response->json('relationships'), 'value'));
        $this->join(['relationship' => 'other'])->assertUnprocessable()->assertJsonValidationErrors('relationship_other');
        $this->join(['relationship' => 'invalid'])->assertUnprocessable()->assertJsonValidationErrors('relationship');
    }

    public function test_family_joins_without_creating_a_user_account(): void
    {
        $result = $this->join(['relationship' => 'other', 'relationship_other' => 'Trusted neighbour'])->assertOk();
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('family_members', 1);
        $result->assertJsonPath('member.relationship_other', 'Trusted neighbour');
        $this->assertArrayNotHasKey('code_hash', $result->json('member'));
        $this->asToken($result->json('token'));
        $this->getJson('/api/family/profile')->assertOk();
        $this->getJson('/api/family/patients/1')->assertOk()->assertJsonPath('patient.first_name', 'Fake');
        $this->getJson('/api/family/patients/2')->assertForbidden();
        $this->getJson('/api/dashboard')->assertForbidden();
    }

    public function test_returning_name_reuses_identity_and_new_names_join_same_patient(): void
    {
        $id = $this->join()->assertOk()->json('member.id');
        $this->join(['name' => '  Test   Relative  '])->assertOk()->assertJsonPath('member.id', $id);
        $this->join(['name' => 'Another Relative', 'relationship' => 'father'])->assertOk()->assertJsonPath('member.patient_id', 1);
        $this->assertDatabaseCount('family_members', 2);
    }

    public function test_wrong_code_and_non_string_input_are_rejected(): void
    {
        $this->join(['code' => 'AAAAAAAAAAAA'])->assertUnprocessable();
        $this->join(['name' => ['invalid']])->assertUnprocessable();
        $this->join(['name' => '   '])->assertUnprocessable();
        $this->assertDatabaseCount('family_members', 0);
    }

    public function test_rotation_revokes_old_sessions_and_requires_new_code(): void
    {
        $first = $this->join()->assertOk()->json();
        $this->asToken($this->adminToken);
        $newCode = $this->postJson('/api/patients/1/family-code')->assertOk()->json('code');
        $this->assertNotSame($this->code, $newCode);
        $this->asToken($first['token']);
        $this->getJson('/api/family/profile')->assertUnauthorized();
        $this->asToken('');
        $this->join()->assertUnprocessable();
        $this->join(['code' => $newCode])->assertOk()->assertJsonPath('member.id', $first['member']['id']);
    }

    public function test_admin_can_revoke_code_and_deactivate_member(): void
    {
        $first = $this->join()->assertOk()->json();
        $this->asToken($this->adminToken);
        $this->patchJson('/api/family-members/'.$first['member']['id'].'/deactivate')->assertOk();
        $this->asToken('');
        $this->join()->assertStatus(409);
        $this->asToken($this->adminToken);
        $this->deleteJson('/api/patients/1/family-code')->assertOk();
        $this->asToken('');
        $this->join(['name' => 'New Person'])->assertUnprocessable();
    }

    public function test_member_cannot_generate_or_revoke_code_and_can_logout(): void
    {
        $token = $this->join()->assertOk()->json('token');
        $this->asToken($token);
        $this->postJson('/api/patients/1/family-code')->assertForbidden();
        $this->deleteJson('/api/patients/1/family-code')->assertForbidden();
        $this->postJson('/api/family/logout')->assertOk();
        $this->asToken($token);
        $this->getJson('/api/family/profile')->assertUnauthorized();
    }

    public function test_temporary_blade_contains_test_forms_and_no_embedded_credentials(): void
    {
        $this->get('/backend-test')->assertOk()->assertSee('Add Family')
            ->assertSee('relationship_other')->assertSee('family-code')->assertDontSee('Wisal@123');
    }

    public function test_patient_gets_only_own_family_names_without_join_links(): void
    {
        $this->join()->assertOk();
        DB::table('users')->insert(['id' => 2, 'role' => 'patient', 'status' => 'active']);
        DB::table('patients')->where('id', 1)->update(['user_id' => 2]);
        $patientToken = User::findOrFail(2)->createToken('patient', ['patient'])->plainTextToken;
        $this->asToken($patientToken);
        $response = $this->getJson('/api/portal/family?patient_id=2')->assertOk()
            ->assertJsonPath('patient.id', 1)->assertJsonPath('patient.first_name', 'Fake')
            ->assertJsonPath('code_active', true)->assertJsonPath('members.0.name', 'Test Relative');
        $this->assertArrayNotHasKey('share_url', $response->json());
        $this->assertStringNotContainsString($this->code, $response->getContent());
        $this->assertArrayNotHasKey('normalized_name', $response->json('members.0'));
    }

    public function test_inline_form_patient_must_match_the_code_before_joining(): void
    {
        $this->join(['patient_id' => 2])->assertUnprocessable();
        $this->assertDatabaseCount('family_members', 0);
        $this->join(['patient_id' => 1])->assertOk()
            ->assertJsonPath('patient.id', 1)->assertJsonPath('patient.first_name', 'Fake');
    }

    public function test_family_profile_returns_verified_patient_name_without_patient_account_access(): void
    {
        $result = $this->join()->assertOk();
        $this->asToken($result->json('token'));
        $this->getJson('/api/family/profile')->assertOk()->assertJsonPath('patient.first_name', 'Fake');
        $this->getJson('/api/portal/family')->assertForbidden();
    }

    public function test_blade_has_inline_family_form_without_sharing_controls(): void
    {
        $this->get('/backend-test')->assertOk()
            ->assertSee('العائلة ومقدّمو الرعاية')->assertSee('patient-add-family-form')
            ->assertSee('patient-relationship-other')->assertSee('family-patient-name')
            ->assertDontSee('family-share-url')->assertDontSee('copy-family-link')->assertDontSee('رابط الانضمام');
    }
}
