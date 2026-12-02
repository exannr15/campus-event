<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        return view('home');
    }

    public function login(): View
    {
        return view('auth.login');
    }

    public function register(): View
    {
        return view('auth.register');
    }

    public function mahasiswaDashboard(): View
    {
        return view('mahasiswa.dashboard');
    }

    public function panitiaDashboard(): View
    {
        return view('panitia.dashboard');
    }
}
