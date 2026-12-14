<?php

declare(strict_types=1);

use App\Http\Controllers\Web\PageController;
use App\Http\Controllers\Web\TicketPaymentProofController;
use App\Http\Controllers\Web\TicketPdfController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/login', [PageController::class, 'login'])->name('login');
Route::get('/register', [PageController::class, 'register'])->name('register');
Route::get('/mahasiswa/dashboard', [PageController::class, 'mahasiswaDashboard'])->name('mahasiswa.dashboard');
Route::get('/mahasiswa/tickets/{ticket:ticket_code}/pdf', [TicketPdfController::class, 'download'])
    ->middleware('auth:sanctum')
    ->name('mahasiswa.tickets.pdf');
Route::get('/tickets/{ticket:ticket_code}/payment-proof', [TicketPaymentProofController::class, 'show'])
    ->middleware('auth:sanctum')
    ->name('tickets.payment-proof');
Route::get('/panitia/dashboard', [PageController::class, 'panitiaDashboard'])->name('panitia.dashboard');
