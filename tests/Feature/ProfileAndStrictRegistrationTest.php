<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileAndStrictRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_rejects_random_characters_invalid_nim_phone_email_and_weak_password(): void
    {
        // Mahasiswa dengan data asal / karakter acak -> wajib ditolak 422
        $this->postJson('/api/register', [
            'name' => 'user123!@#',
            'email' => 'abc@xyz',
            'role' => UserRole::MAHASISWA->value,
            'university' => 'Univ @#$%',
            'nim' => 'ABC12345',
            'phone' => '12345',
            'password' => 'password123', // tidak ada huruf besar
            'password_confirmation' => 'password123',
        ])->assertUnprocessable()
            ->assertJsonPath('status', 'error')
            ->assertJsonStructure([
                'status',
                'message',
                'errors' => ['name', 'email', 'university', 'nim', 'phone', 'password'],
            ]);

        // Panitia dengan organization_name simbol acak -> wajib ditolak 422
        $this->postJson('/api/register', [
            'name' => 'Dewi Lestari',
            'email' => 'dewi.valid@gmail.com',
            'role' => UserRole::PANITIA->value,
            'organization_name' => 'BEM @#$%!',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertUnprocessable()
            ->assertJsonPath('status', 'error')
            ->assertJsonStructure(['status', 'message', 'errors' => ['organization_name']]);
    }

    public function test_mahasiswa_and_panitia_can_view_and_update_profile_with_strict_validation(): void
    {
        $mahasiswa = User::factory()->create([
            'name' => 'Budi Lama',
            'role' => UserRole::MAHASISWA,
            'university' => 'Universitas Lama',
            'phone' => '081234567890',
        ]);

        Sanctum::actingAs($mahasiswa);

        $this->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('data.name', 'Budi Lama');

        // Nama dengan angka/simbol dan nomor HP invalid -> ditolak 422
        $this->putJson('/api/profile', [
            'name' => 'Budi 999!',
            'university' => 'Univ @#$',
            'phone' => '02155555',
        ])->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['name', 'university', 'phone']]);

        // Update valid -> 200 OK
        $this->putJson('/api/profile', [
            'name' => 'Budi Santoso',
            'university' => 'Universitas Indonesia',
            'phone' => '+6281234567899',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Budi Santoso')
            ->assertJsonPath('data.university', 'Universitas Indonesia')
            ->assertJsonPath('data.phone', '+6281234567899');

        // Panitia update organization_name
        $panitia = User::factory()->create([
            'name' => 'Panitia Lama',
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Lama',
            'nim' => null,
            'university' => null,
            'phone' => null,
        ]);

        Sanctum::actingAs($panitia);

        $this->putJson('/api/profile', [
            'name' => 'Panitia Baru',
            'organization_name' => 'BEM Fakultas Teknik & Sains',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Panitia Baru')
            ->assertJsonPath('data.organization_name', 'BEM Fakultas Teknik & Sains');
    }

    public function test_user_can_change_password_and_wrong_current_or_weak_password_is_rejected(): void
    {
        $user = User::factory()->create([
            'email' => 'ganti.sandi@gmail.com',
            'password' => 'OldPass123',
        ]);

        Sanctum::actingAs($user);

        // Current password salah -> 422
        $this->putJson('/api/profile/password', [
            'current_password' => 'SalahPass123',
            'password' => 'NewPass123',
            'password_confirmation' => 'NewPass123',
        ])->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['current_password']]);

        // Password baru lemah (tanpa huruf besar) -> 422
        $this->putJson('/api/profile/password', [
            'current_password' => 'OldPass123',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['password']]);

        // Ganti password valid -> 200 OK
        $this->putJson('/api/profile/password', [
            'current_password' => 'OldPass123',
            'password' => 'NewStrongPass99',
            'password_confirmation' => 'NewStrongPass99',
        ])->assertOk()
            ->assertJsonPath('status', 'success');

        // Login menggunakan password baru berhasil
        $this->postJson('/api/login', [
            'email' => 'ganti.sandi@gmail.com',
            'password' => 'NewStrongPass99',
        ])->assertOk();
    }

    public function test_custom_404_page_renders_cleanly(): void
    {
        $this->get('/halaman-yang-tidak-pernah-ada')
            ->assertNotFound()
            ->assertSee('Halaman Tidak Ditemukan');
    }
}
