<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Event;
use App\Models\Ticket;
use App\Policies\EventPolicy;
use App\Policies\TicketPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Event::class, EventPolicy::class);
        Gate::policy(Ticket::class, TicketPolicy::class);

        RateLimiter::for('auth', function (Request $request): Limit {
            $identifier = strtolower((string) $request->input('email', 'guest')).'|'.$request->ip();

            return Limit::perMinute(5)->by($identifier);
        });

        RateLimiter::for('tickets', function (Request $request): Limit {
            $identifier = (string) ($request->user()?->id ?: $request->ip());

            return Limit::perMinute(20)->by($identifier);
        });
    }
}
