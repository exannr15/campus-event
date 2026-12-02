<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class WebPagesTest extends TestCase
{
    public function test_all_client_app_pages_render_successfully(): void
    {
        $this->get('/')->assertOk()->assertSee('Event Kampus Tersedia');
        $this->get('/login')->assertOk()->assertSee('Masuk Cepat dengan Akun Demo');
        $this->get('/register')->assertOk()->assertSee('Buat Akun Baru');
        $this->get('/mahasiswa/dashboard')->assertOk()->assertSee('Dashboard Mahasiswa');
        $this->get('/panitia/dashboard')->assertOk()->assertSee('Dashboard Panitia');
    }
}
