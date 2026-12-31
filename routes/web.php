<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Customer\BookingController as CustomerBookingController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\EventController as CustomerEventController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Organiser\CustomerController as OrganiserCustomerController;
use App\Http\Controllers\Organiser\DashboardController as OrganiserDashboardController;
use App\Http\Controllers\Organiser\EventController as OrganiserEventController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Webhook\StripeWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');

/*
|--------------------------------------------------------------------------
| Guest only (sign in, sign up)
|--------------------------------------------------------------------------
*/

Route::middleware('guest:web')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');

    Route::get('/signup', [RegisterController::class, 'create'])->name('register');
    Route::post('/signup', [RegisterController::class, 'store'])->middleware('throttle:registration')->name('register.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth:web')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Stripe webhook
|--------------------------------------------------------------------------
|
| Stripe cannot sign in, so this endpoint is public. The payload signature is
| verified against the webhook secret before any booking is touched.
|
*/

Route::post('/webhooks/stripe', [StripeWebhookController::class, 'handle'])
    ->name('webhooks.stripe');

/*
|--------------------------------------------------------------------------
| Public event catalogue
|--------------------------------------------------------------------------
|
| Published, upcoming events are browsable without an account. Booking needs
| a customer account, so the booking action asks guests to sign in.
|
*/

Route::get('/events', [CustomerEventController::class, 'index'])->name('events.index');
Route::get('/events/{event}', [CustomerEventController::class, 'show'])->name('events.show');

Route::post('/events/{event}/book', [CustomerBookingController::class, 'store'])
    ->middleware(['auth:web', 'role:customer', 'throttle:booking'])
    ->name('customer.events.book');

/*
|--------------------------------------------------------------------------
| Signed in: profile (any role)
|--------------------------------------------------------------------------
*/

Route::middleware('auth:web')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

/*
|--------------------------------------------------------------------------
| Admin area: super admin and admin
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:web', 'role:super_admin,admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::get('/staff/create', [StaffController::class, 'create'])->name('staff.create');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::get('/staff/{staff}', [StaffController::class, 'show'])->name('staff.show');
        Route::get('/staff/{staff}/edit', [StaffController::class, 'edit'])->name('staff.edit');
        Route::patch('/staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
        Route::patch('/staff/{staff}/status', [StaffController::class, 'toggleStatus'])->name('staff.status');
        Route::delete('/staff/{staff}', [StaffController::class, 'destroy'])->name('staff.destroy');

        Route::get('/events', [AdminEventController::class, 'index'])->name('events.index');
        Route::get('/events/create', [AdminEventController::class, 'create'])->name('events.create');
        Route::post('/events', [AdminEventController::class, 'store'])->name('events.store');
        Route::get('/events/{event}', [AdminEventController::class, 'show'])->name('events.show');
        Route::get('/events/{event}/edit', [AdminEventController::class, 'edit'])->name('events.edit');
        Route::patch('/events/{event}', [AdminEventController::class, 'update'])->name('events.update');
        Route::patch('/events/{event}/status', [AdminEventController::class, 'toggleStatus'])->name('events.status');
        Route::delete('/events/{event}', [AdminEventController::class, 'destroy'])->name('events.destroy');
        Route::post('/events/{event}/dates', [AdminEventController::class, 'storeOccurrence'])->name('events.occurrences.store');
        Route::delete('/events/{event}/dates/{occurrence}', [AdminEventController::class, 'destroyOccurrence'])->name('events.occurrences.destroy');
    });

/*
|--------------------------------------------------------------------------
| Organiser area
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:web', 'role:organiser'])
    ->prefix('organiser')
    ->name('organiser.')
    ->group(function () {
        Route::get('/dashboard', [OrganiserDashboardController::class, 'index'])->name('dashboard');

        Route::get('/customers', [OrganiserCustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/{customer}', [OrganiserCustomerController::class, 'show'])->name('customers.show');
        Route::patch('/customers/{customer}/status', [OrganiserCustomerController::class, 'toggleStatus'])->name('customers.status');

        Route::get('/events', [OrganiserEventController::class, 'index'])->name('events.index');
        Route::get('/events/create', [OrganiserEventController::class, 'create'])->name('events.create');
        Route::post('/events', [OrganiserEventController::class, 'store'])->name('events.store');
        Route::get('/events/{event}', [OrganiserEventController::class, 'show'])->name('events.show');
        Route::get('/events/{event}/edit', [OrganiserEventController::class, 'edit'])->name('events.edit');
        Route::patch('/events/{event}', [OrganiserEventController::class, 'update'])->name('events.update');
        Route::patch('/events/{event}/status', [OrganiserEventController::class, 'toggleStatus'])->name('events.status');
        Route::delete('/events/{event}', [OrganiserEventController::class, 'destroy'])->name('events.destroy');
        Route::post('/events/{event}/dates', [OrganiserEventController::class, 'storeOccurrence'])->name('events.occurrences.store');
        Route::delete('/events/{event}/dates/{occurrence}', [OrganiserEventController::class, 'destroyOccurrence'])->name('events.occurrences.destroy');
    });

/*
|--------------------------------------------------------------------------
| Customer area
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:web', 'role:customer'])
    ->prefix('account')
    ->name('customer.')
    ->group(function () {
        Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');

        Route::get('/bookings', [CustomerBookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/{booking}', [CustomerBookingController::class, 'show'])->name('bookings.show');
        Route::post('/bookings/{booking}/pay', [CustomerBookingController::class, 'pay'])
            ->middleware('throttle:booking')
            ->name('bookings.pay');
        Route::delete('/bookings/{booking}', [CustomerBookingController::class, 'destroy'])->name('bookings.destroy');
    });
