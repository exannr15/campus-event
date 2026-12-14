<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\TicketController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

$webSessionMiddleware = [
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
];

// Public Authentication Routes
Route::post('/register', [AuthController::class, 'register'])->middleware([...$webSessionMiddleware, 'throttle:auth']);
Route::post('/login', [AuthController::class, 'login'])->middleware([...$webSessionMiddleware, 'throttle:5,1']);

// Public Event Listing & Detail
Route::get('/events', [EventController::class, 'index']);
Route::get('/events/{event}', [EventController::class, 'show'])->whereNumber('event');

// Protected Routes (Sanctum)
Route::middleware('auth:sanctum')->group(function () use ($webSessionMiddleware): void {
    Route::post('/logout', [AuthController::class, 'logout'])->middleware($webSessionMiddleware);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::put('/profile/password', [ProfileController::class, 'updatePassword']);
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->whereNumber('ticket');

    // Role: Panitia BEM/Fakultas
    Route::middleware('role:panitia')->group(function (): void {
        Route::get('/panitia/events', [EventController::class, 'panitiaIndex']);
        Route::get('/panitia/pending-payments', [TicketController::class, 'pendingPayments']);
        Route::post('/tickets/{ticket}/verify-payment', [TicketController::class, 'verifyPayment'])
            ->whereNumber('ticket')
            ->middleware('throttle:15,1');
        Route::post('/events', [EventController::class, 'store']);
        Route::post('/events/{event}', [EventController::class, 'update'])->whereNumber('event');
        Route::put('/events/{event}', [EventController::class, 'update'])->whereNumber('event');
        Route::patch('/events/{event}', [EventController::class, 'update'])->whereNumber('event');
        Route::delete('/events/{event}', [EventController::class, 'destroy'])->whereNumber('event');
        Route::get('/events/{event}/organizers', [EventController::class, 'organizers'])->whereNumber('event');
        Route::post('/events/{event}/organizers', [EventController::class, 'addOrganizer'])->whereNumber('event');
        Route::delete('/events/{event}/organizers/{user}', [EventController::class, 'removeOrganizer'])->whereNumber(['event', 'user']);
        Route::get('/events/{event}/tickets', [EventController::class, 'tickets'])->whereNumber('event');
        Route::get('/events/{event}/export-csv', [EventController::class, 'exportCsv'])->whereNumber('event');
        Route::post('/tickets/check-in', [TicketController::class, 'checkIn'])->middleware('throttle:15,1');
    });

    // Role: Mahasiswa
    Route::middleware('role:mahasiswa')->group(function (): void {
        Route::post('/events/{event}/claim', [TicketController::class, 'claim'])
            ->whereNumber('event')
            ->middleware('throttle:15,1');
        Route::post('/events/{event}/waitlist', [TicketController::class, 'joinWaitlist'])->whereNumber('event');
        Route::delete('/events/{event}/waitlist', [TicketController::class, 'leaveWaitlist'])->whereNumber('event');
        Route::get('/my-waitlists', [TicketController::class, 'myWaitlists']);
        Route::post('/tickets/{ticket}/cancel', [TicketController::class, 'cancel'])->whereNumber('ticket');
        Route::delete('/tickets/{ticket}', [TicketController::class, 'destroy'])->whereNumber('ticket');
        Route::get('/my-tickets', [TicketController::class, 'myTickets']);
    });
});
