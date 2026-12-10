<?php

namespace App\Providers;

use App\Contracts\Calendar;
use App\Models\User;
use App\Services\CampusCalendar;
use App\Services\LogCalendar;
use App\Support\CurrentFaculty;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CurrentFaculty::class);

        // Code that needs the calendar asks for the contract. The config picks the class.
        $this->app->bind(Calendar::class, fn ($app) => match (config('services.calendar.driver')) {
            'log' => $app->make(LogCalendar::class),
            default => $app->make(CampusCalendar::class),
        });
    }

    public function boot(): void
    {
        Gate::define('admin', fn (User $user) => $user->isAdmin());

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        View::share('faculty', $this->app->make(CurrentFaculty::class));
    }
}
