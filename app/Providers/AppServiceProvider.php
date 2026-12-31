<?php

namespace App\Providers;

use App\Models\Event;
use App\Services\BookingService;
use App\Services\Payments\NullGateway;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\StripeGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Stripe\StripeClient;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(StripeClient::class, function () {
            return new StripeClient(config('services.stripe.secret_key') ?? 'sk_test_placeholder');
        });

        // Stripe is used whenever it is configured, otherwise bookings are
        // confirmed without a payment provider.
        $this->app->bind(PaymentGateway::class, function ($app) {
            if (filled(config('services.stripe.secret_key'))) {
                return new StripeGateway(
                    $app->make(StripeClient::class),
                    $app->make(BookingService::class),
                );
            }

            return new NullGateway($app->make(BookingService::class));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // 20 sign in attempts per minute per email + IP (the controller adds
        // a stricter 5-attempt lockout per account).
        RateLimiter::for('login', function (Request $request) {
            $key = Str::transliterate(Str::lower((string) $request->input('email')).'|'.$request->ip());

            return Limit::perMinute(20)->by($key)->response(function () {
                return back()->withErrors(['email' => 'Too many sign in attempts. Please wait a moment and try again.']);
            });
        });

        // 10 sign ups per hour per IP.
        RateLimiter::for('registration', function (Request $request) {
            return Limit::perHour(10)->by($request->ip())->response(function () {
                return back()->withErrors(['email' => 'Too many accounts created from this connection. Please try again later.']);
            });
        });

        // 20 booking attempts per minute per customer, so a double click
        // cannot flood the payment provider with checkout sessions.
        RateLimiter::for('booking', function (Request $request) {
            $key = 'booking|'.($request->user()?->id ?? $request->ip());

            return Limit::perMinute(20)->by($key)->response(function () {
                return back()->with('error', 'Too many booking attempts. Please wait a moment and try again.');
            });
        });

        // Sidebar counters, scoped to whatever the signed in user may see.
        View::composer('layouts.app', function (ViewContract $view) {
            $user = request()->user();

            if (! $user) {
                return;
            }

            if ($user->isAdministrator()) {
                $scope = $user->isSuperAdmin()
                    ? Event::query()
                    : Event::query()->where('organisation_id', $user->organisation_id ?? 0);

                $view->with('sidebarEventCount', (clone $scope)->count());

                return;
            }

            if ($user->isOrganiser()) {
                $view->with('sidebarEventCount', Event::query()
                    ->where('organisation_id', $user->organisation_id ?? 0)
                    ->count());

                return;
            }

            $view->with('sidebarBookingCount', $user->bookings()->count());
        });
    }
}
