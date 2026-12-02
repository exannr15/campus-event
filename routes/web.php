<?php

declare(strict_types=1);

use App\Http\Controllers\Web\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/login', [PageController::class, 'login'])->name('login');
Route::get('/register', [PageController::class, 'register'])->name('register');
Route::get('/mahasiswa/dashboard', [PageController::class, 'mahasiswaDashboard'])->name('mahasiswa.dashboard');
Route::get('/panitia/dashboard', [PageController::class, 'panitiaDashboard'])->name('panitia.dashboard');
