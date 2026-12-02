<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $panitiaBem = User::query()->create([
            'name' => 'Ketua Panitia BEM',
            'email' => 'panitia@gmail.com',
            'nim' => null,
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Universitas Nusantara',
            'university' => null,
            'phone' => null,
            'password' => 'password123',
        ]);

        $panitiaTeknik = User::query()->create([
            'name' => 'Koordinator Acara Teknik',
            'email' => 'panitia2@gmail.com',
            'nim' => null,
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Fakultas Teknik',
            'university' => null,
            'phone' => null,
            'password' => 'password123',
        ]);

        for ($i = 1; $i <= 20; $i++) {
            User::query()->create([
                'name' => "Mahasiswa {$i}",
                'email' => "mahasiswa{$i}@gmail.com",
                'nim' => sprintf('2026%04d', $i),
                'role' => UserRole::MAHASISWA,
                'organization_name' => null,
                'university' => 'Universitas Nusantara',
                'phone' => sprintf('08123456%04d', $i),
                'password' => 'password123',
            ]);
        }

        // Event milik Panitia BEM Universitas
        Event::query()->create([
            'title' => 'Konser Kampus 2026',
            'description' => 'Konser musik tahunan BEM Universitas dengan kuota terbatas untuk pengujian high-concurrency ticket claiming.',
            'event_date' => now()->addDays(14)->setTime(19, 0),
            'location' => 'Auditorium Utama Kampus',
            'total_quota' => 5,
            'available_quota' => 5,
            'price' => 0,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitiaBem->id,
            'user_id' => $panitiaBem->id,
        ]);

        Event::query()->create([
            'title' => 'Seminar Nasional AI & Arsitektur Sistem',
            'description' => 'Diskusi mendalam bersama praktisi industri mengenai sistem terdistribusi dan rekayasa perangkat lunak modern.',
            'event_date' => now()->addDays(21)->setTime(9, 0),
            'location' => 'Aula Rektorat Lantai 3',
            'total_quota' => 40,
            'available_quota' => 40,
            'price' => 25000,
            'payment_info' => 'BCA 1234567890 a.n. BEM Universitas Nusantara / DANA 081234560001',
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitiaBem->id,
            'user_id' => $panitiaBem->id,
        ]);

        // Event milik Panitia BEM Fakultas Teknik
        Event::query()->create([
            'title' => 'Workshop Cloud & DevOps Engineering',
            'description' => 'Pelatihan langsung deployment container, CI/CD pipeline, dan monitoring aplikasi produksi.',
            'event_date' => now()->addDays(18)->setTime(13, 0),
            'location' => 'Lab Komputer Gedung Fakultas Teknik',
            'total_quota' => 25,
            'available_quota' => 25,
            'price' => 50000,
            'payment_info' => 'Mandiri 9876543210 a.n. BEM Fakultas Teknik / GoPay 081234560002',
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitiaTeknik->id,
            'user_id' => $panitiaTeknik->id,
        ]);

        Event::query()->create([
            'title' => 'Tech Expo & Pameran Inovasi Mahasiswa',
            'description' => 'Pameran karya riset, robotika, dan startup mahasiswa Fakultas Teknik terbuka untuk umum.',
            'event_date' => now()->addDays(28)->setTime(10, 0),
            'location' => 'Hall Utama Fakultas Teknik',
            'total_quota' => 60,
            'available_quota' => 60,
            'price' => 0,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitiaTeknik->id,
            'user_id' => $panitiaTeknik->id,
        ]);
    }
}
