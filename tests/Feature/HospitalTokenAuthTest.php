<?php

namespace Tests\Feature;

use App\Models\Hospital;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class HospitalTokenAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        URL::forceRootUrl('http://localhost');

        (require database_path('migrations/0001_01_01_000001_create_core_system_tables.php'))->up();
        (require database_path('migrations/0001_01_01_000002_create_hospital_and_agent_tables.php'))->up();
    }

    public function test_encrypted_hospital_token_api_authenticates_successfully(): void
    {
        $plainToken = '1|abc123plainHospitalTokenValue';
        $hospital = Hospital::create([
            'hospcode' => '10701',
            'name' => 'โรงพยาบาลยโสธร',
            'token_api' => $plainToken,
            'is_active' => true,
        ]);

        // Verify token_api is actually stored encrypted in DB
        $raw = DB::table('hospitals')->where('id', $hospital->id)->value('token_api');
        $this->assertNotSame($plainToken, $raw);
        $this->assertSame($plainToken, Crypt::decryptString($raw));

        $this->withHeaders([
            'Authorization' => 'Bearer ' . $plainToken,
        ])->postJson('/api/agent/verify', [
            'hospcode' => '10701',
        ])->assertOk()
          ->assertJson([
              'status' => 'success',
              'matched' => true,
              'hospital_code' => '10701',
          ]);
    }

    public function test_invalid_token_returns_401(): void
    {
        Hospital::create([
            'hospcode' => '10701',
            'name' => 'โรงพยาบาลยโสธร',
            'token_api' => '1|realToken',
            'is_active' => true,
        ]);

        $this->withHeaders([
            'Authorization' => 'Bearer 1|wrongToken',
        ])->postJson('/api/agent/verify', [
            'hospcode' => '10701',
        ])->assertStatus(401)
          ->assertJson([
              'status' => 'unauthorized',
              'message' => 'Unauthenticated: Invalid or expired token.',
          ]);
    }

    public function test_inactive_hospital_with_valid_token_returns_401(): void
    {
        $plainToken = '2|inactiveHospitalToken';
        Hospital::create([
            'hospcode' => '10963',
            'name' => 'โรงพยาบาลทรายมูล',
            'token_api' => $plainToken,
            'is_active' => false,
        ]);

        $this->withHeaders([
            'Authorization' => 'Bearer ' . $plainToken,
        ])->postJson('/api/agent/verify', [
            'hospcode' => '10963',
        ])->assertStatus(401);
    }

    public function test_legacy_plaintext_token_api_authenticates_successfully(): void
    {
        $plainToken = '3|legacyPlainToken';
        DB::table('hospitals')->insert([
            'hospcode' => '10964',
            'name' => 'โรงพยาบาลกุดชุม',
            'token_api' => $plainToken,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->postJson('/api/agent/verify', [
            'hospcode' => '10964',
            'token' => $plainToken,
        ])->assertOk()
          ->assertJson([
              'status' => 'success',
              'hospital_code' => '10964',
          ]);
    }
}
