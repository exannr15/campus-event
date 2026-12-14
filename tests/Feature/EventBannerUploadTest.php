<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EventBannerUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_panitia_can_upload_replace_and_delete_event_banner_image_cleanly(): void
    {
        Storage::fake('public');

        $panitia = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Fakultas Ilmu Komputer',
            'nim' => null,
        ]);

        Sanctum::actingAs($panitia);

        // 1. Buat event dengan banner_image valid
        $banner1 = UploadedFile::fake()->create('poster_konser.jpg', 300, 'image/jpeg');
        $created = $this->post('/api/events', [
            'title' => 'Konser Musik Kampus',
            'description' => 'Konser dengan poster resmi.',
            'event_date' => now()->addDays(10)->toDateTimeString(),
            'location' => 'Auditorium Utama',
            'total_quota' => 50,
            'price' => 0,
            'banner_image' => $banner1,
        ], ['Accept' => 'application/json']);

        $created->assertCreated()
            ->assertJsonPath('status', 'success');

        $eventId = $created->json('data.id');
        $firstBannerPath = $created->json('data.banner_image');

        $this->assertNotNull($firstBannerPath);
        $this->assertStringStartsWith('event_banners/', (string) $firstBannerPath);
        $this->assertStringContainsString('/storage/event_banners/', (string) $created->json('data.banner_image_url'));
        Storage::disk('public')->assertExists($firstBannerPath);

        // 2. Ganti banner event -> file lama dihapus, file baru tersimpan
        $banner2 = UploadedFile::fake()->create('poster_baru.png', 250, 'image/png');
        $updated = $this->post("/api/events/{$eventId}", [
            'total_quota' => 60,
            'banner_image' => $banner2,
        ], ['Accept' => 'application/json']);

        $updated->assertOk()
            ->assertJsonPath('data.total_quota', 60);

        $secondBannerPath = $updated->json('data.banner_image');
        $this->assertNotSame($firstBannerPath, $secondBannerPath);
        Storage::disk('public')->assertMissing($firstBannerPath);
        Storage::disk('public')->assertExists($secondBannerPath);

        // 3. Hapus event tanpa tiket -> file banner juga terhapus dari storage
        $this->deleteJson("/api/events/{$eventId}")->assertOk();
        Storage::disk('public')->assertMissing($secondBannerPath);
    }

    public function test_deleting_paid_event_removes_related_tickets_banner_image_and_payment_proof_files(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $panitia = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Fakultas Ekonomi',
            'nim' => null,
        ]);
        $mahasiswa = User::factory()->create(['role' => UserRole::MAHASISWA]);

        Sanctum::actingAs($panitia);
        $created = $this->post('/api/events', [
            'title' => 'Workshop Berbayar Hapus Bersih',
            'event_date' => now()->addDays(12)->toDateTimeString(),
            'location' => 'Aula Utama',
            'total_quota' => 10,
            'price' => 50000,
            'payment_info' => 'BCA 1234567890',
            'banner_image' => UploadedFile::fake()->create('banner.jpg', 200, 'image/jpeg'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $eventId = $created->json('data.id');
        $bannerPath = $created->json('data.banner_image');

        Sanctum::actingAs($mahasiswa);
        $claim = $this->post("/api/events/{$eventId}/claim", [
            'payment_proof' => UploadedFile::fake()->create('proof.png', 150, 'image/png'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $proofPath = $claim->json('data.payment_proof');

        Storage::disk('public')->assertExists($bannerPath);
        Storage::disk('local')->assertExists($proofPath);
        Storage::disk('public')->assertMissing($proofPath);

        // Owner menghapus event -> event, tiket terkait, banner_image, dan payment_proof terhapus bersih
        Sanctum::actingAs($panitia);
        $this->deleteJson("/api/events/{$eventId}")->assertOk();

        $this->assertDatabaseMissing('events', ['id' => $eventId]);
        $this->assertDatabaseMissing('tickets', ['event_id' => $eventId]);
        Storage::disk('public')->assertMissing($bannerPath);
        Storage::disk('local')->assertMissing($proofPath);
    }

    public function test_uploading_non_image_as_event_banner_is_rejected_with_422(): void
    {
        Storage::fake('public');

        $panitia = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Kampus',
            'nim' => null,
        ]);

        Sanctum::actingAs($panitia);

        $invalidFile = UploadedFile::fake()->create('malicious.pdf', 100, 'application/pdf');

        $this->post('/api/events', [
            'title' => 'Event Invalid Banner',
            'event_date' => now()->addDays(5)->toDateTimeString(),
            'location' => 'Kampus',
            'total_quota' => 10,
            'banner_image' => $invalidFile,
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['banner_image']]);
    }
}
