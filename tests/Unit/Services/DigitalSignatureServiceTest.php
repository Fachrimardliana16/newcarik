<?php

namespace Tests\Unit\Services;

use App\Models\User;
use App\Services\DigitalSignatureService;
use Database\Seeders\ANRISeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DigitalSignatureServiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->seed(UserSeeder::class);
        $this->seed(ANRISeeder::class);

        $this->user = User::where('username', 'superadmin')->first();
    }

    /** @test */
    public function test_it_can_generate_key_pair_for_user()
    {
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@test.com',
            'username' => 'testuser',
            'password' => bcrypt('password'),
        ]);

        $this->assertNull($user->signature_private_key);
        $this->assertNull($user->signature_public_key);

        DigitalSignatureService::generateKeyPair($user);

        $this->assertNotNull($user->fresh()->signature_private_key);
        $this->assertNotNull($user->fresh()->signature_public_key);
    }

    /** @test */
    public function test_it_can_sign_and_verify_data()
    {
        DigitalSignatureService::generateKeyPair($this->user);

        $data = 'Test data to sign';
        $signature = DigitalSignatureService::sign($this->user, $data);

        $this->assertNotNull($signature);
        $this->assertIsString($signature);

        $publicKey = $this->user->signature_public_key;
        $isValid = DigitalSignatureService::verify($data, $signature, $publicKey);

        $this->assertTrue($isValid);
    }

    /** @test */
    public function test_it_returns_false_for_invalid_signature()
    {
        DigitalSignatureService::generateKeyPair($this->user);

        $data = 'Test data to sign';
        $signature = DigitalSignatureService::sign($this->user, $data);
        $publicKey = $this->user->signature_public_key;

        $isValid = DigitalSignatureService::verify('Different data', $signature, $publicKey);

        $this->assertFalse($isValid);
    }

    /** @test */
    public function test_it_returns_null_when_user_has_no_private_key()
    {
        $userWithoutKeys = User::factory()->create([
            'name' => 'No Keys User',
            'email' => 'nokeys@test.com',
            'username' => 'nokeys',
            'password' => bcrypt('password'),
        ]);

        $signature = DigitalSignatureService::sign($userWithoutKeys, 'test');

        $this->assertNull($signature);
    }

    /** @test */
    public function test_signature_is_deterministic_for_same_data_and_key()
    {
        DigitalSignatureService::generateKeyPair($this->user);

        $data = 'Test data';
        $signature1 = DigitalSignatureService::sign($this->user, $data);
        $signature2 = DigitalSignatureService::sign($this->user, $data);

        $this->assertEquals($signature1, $signature2);
    }
}
