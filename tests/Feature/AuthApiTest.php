<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_can_register_with_university_nim_phone_and_receive_sanctum_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@gmail.com',
            'role' => UserRole::MAHASISWA->value,
            'university' => 'Universitas Indonesia',
            'nim' => '20269999',
            'phone' => '081234567890',
            'organization_name' => 'Should Be Ignored',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'user' => ['id', 'name', 'email', 'nim', 'role', 'organization_name', 'university', 'phone', 'created_at'],
                    'token',
                    'token_type',
                ],
            ])
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.user.role', UserRole::MAHASISWA->value)
            ->assertJsonPath('data.user.university', 'Universitas Indonesia')
            ->assertJsonPath('data.user.phone', '081234567890')
            ->assertJsonPath('data.user.organization_name', null)
            ->assertJsonPath('data.token_type', 'Bearer');

        $this->assertDatabaseHas('users', [
            'email' => 'budi@gmail.com',
            'nim' => '20269999',
            'university' => 'Universitas Indonesia',
            'phone' => '081234567890',
            'organization_name' => null,
            'role' => UserRole::MAHASISWA->value,
        ]);
    }

    public function test_panitia_can_register_with_organization_name_and_student_fields_are_nulled(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Dewi Lestari',
            'email' => 'dewi.bem@gmail.com',
            'role' => UserRole::PANITIA->value,
            'organization_name' => 'BEM Fakultas Ilmu Komputer',
            'university' => 'Should Be Ignored',
            'nim' => '20268888',
            'phone' => '081299998888',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.user.role', UserRole::PANITIA->value)
            ->assertJsonPath('data.user.organization_name', 'BEM Fakultas Ilmu Komputer')
            ->assertJsonPath('data.user.nim', null)
            ->assertJsonPath('data.user.university', null)
            ->assertJsonPath('data.user.phone', null);

        $this->assertDatabaseHas('users', [
            'email' => 'dewi.bem@gmail.com',
            'role' => UserRole::PANITIA->value,
            'organization_name' => 'BEM Fakultas Ilmu Komputer',
            'nim' => null,
            'university' => null,
            'phone' => null,
        ]);
    }

    public function test_register_validates_role_specific_required_fields(): void
    {
        // Mahasiswa tanpa university, nim, phone -> 422
        $this->postJson('/api/register', [
            'name' => 'Mahasiswa Kosong',
            'email' => 'mhs.kosong@gmail.com',
            'role' => UserRole::MAHASISWA->value,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertUnprocessable()
            ->assertJsonPath('status', 'error')
            ->assertJsonStructure(['status', 'message', 'errors' => ['university', 'nim', 'phone']]);

        // Panitia tanpa organization_name -> 422
        $this->postJson('/api/register', [
            'name' => 'Panitia Kosong',
            'email' => 'panitia.kosong@gmail.com',
            'role' => UserRole::PANITIA->value,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertUnprocessable()
            ->assertJsonPath('status', 'error')
            ->assertJsonStructure(['status', 'message', 'errors' => ['organization_name']]);
    }

    public function test_register_validation_error_uses_standard_json_format(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => '',
            'email' => 'invalid-email',
            'password' => 'short',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('status', 'error')
            ->assertJsonStructure(['status', 'message', 'errors' => ['name', 'email', 'role', 'password']]);
    }

    public function test_user_can_login_access_me_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'panitia@gmail.com',
            'nim' => null,
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Kampus',
            'university' => null,
            'phone' => null,
            'password' => 'password123',
        ]);

        $loginResponse = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $loginResponse->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.user.role', UserRole::PANITIA->value);

        $token = $loginResponse->json('data.token');

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.email', 'panitia@gmail.com');

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'mahasiswa1@gmail.com',
            'password' => 'password123',
        ]);

        $this->postJson('/api/login', [
            'email' => 'mahasiswa1@gmail.com',
            'password' => 'wrongpassword',
        ])->assertUnauthorized()
            ->assertJsonPath('status', 'error')
            ->assertJsonStructure(['status', 'message', 'errors']);
    }

    public function test_unauthenticated_logout_returns_standard_401(): void
    {
        $this->postJson('/api/logout')
            ->assertUnauthorized()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'UNAUTHENTICATED');
    }
}
