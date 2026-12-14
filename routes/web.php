<?php

declare(strict_types=1);

use App\Http\Controllers\Web\PageController;
use App\Http\Controllers\Web\TicketPdfController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/login', [PageController::class, 'login'])->name('login');
Route::get('/register', [PageController::class, 'register'])->name('register');
Route::get('/mahasiswa/dashboard', [PageController::class, 'mahasiswaDashboard'])->name('mahasiswa.dashboard');
Route::get('/mahasiswa/tickets/{ticket}/pdf', [TicketPdfController::class, 'download'])
    ->middleware('auth:sanctum')
    ->whereNumber('ticket')
    ->name('mahasiswa.tickets.pdf');
Route::get('/panitia/dashboard', [PageController::class, 'panitiaDashboard'])->name('panitia.dashboard');
