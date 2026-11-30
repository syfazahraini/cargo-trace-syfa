<?php

use App\Http\Controllers\Api\DashboardController as DashboardJson;
use App\Http\Controllers\Api\GeocodeController;
use App\Http\Controllers\Api\ReverseGeocodeController;
use App\Http\Controllers\Api\TrackingController as TrackingJson;
use App\Http\Controllers\Api\WeatherController;
use App\Http\Controllers\Web\Admin\AuditLogController;
use App\Http\Controllers\Web\Admin\SettingController;
use App\Http\Controllers\Web\Admin\UserController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CarrierController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\ExceptionController;
use App\Http\Controllers\Web\LocationController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\ProfileController;
use App\Http\Controllers\Web\ShipmentRequestController;
use App\Http\Controllers\Web\ShipmentController;
use App\Http\Controllers\Web\TrackingController;
use Illuminate\Support\Facades\Route;

// Language switcher (works for guests and logged-in users)
Route::get('/locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, config('cargotrace.locales'), true), 404);

    return redirect()->back(fallback: '/')->withCookie(cookie('locale', $locale, 60 * 24 * 365));
})->name('locale');

// Public landing page (logged-in users go straight to the dashboard)
Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : view('welcome');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:20,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Own account: profile, password, API tokens
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::post('/profile/tokens', [ProfileController::class, 'createToken'])->name('profile.tokens.store');
    Route::delete('/profile/tokens/{token}', [ProfileController::class, 'revokeToken'])->whereNumber('token')->name('profile.tokens.destroy');

    // Shipment requests: the customer asks and picks an operator; the operator rejects or creates the shipment
    Route::get('/requests', [ShipmentRequestController::class, 'index'])->name('requests.index');
    Route::get('/requests/create', [ShipmentRequestController::class, 'create'])->middleware('role:customer')->name('requests.create');
    Route::post('/requests', [ShipmentRequestController::class, 'store'])->middleware('role:customer')->name('requests.store');
    Route::patch('/requests/{shipmentRequest}/process', [ShipmentRequestController::class, 'process'])->middleware('role:operator')->name('requests.process');
    Route::patch('/requests/{shipmentRequest}/reject', [ShipmentRequestController::class, 'reject'])->middleware('role:operator')->name('requests.reject');

    // Shipments (the export route must be declared before the resource's {shipment} route)
    Route::get('/shipments/export', [ShipmentController::class, 'export'])->name('shipments.export');
    Route::resource('shipments', ShipmentController::class);
    Route::post('/shipments/{shipment}/status', [ShipmentController::class, 'transition'])->name('shipments.transition');
    Route::post('/shipments/{shipment}/tracking', [TrackingController::class, 'store'])->name('tracking.store');
    Route::post('/shipments/{shipment}/exceptions', [ExceptionController::class, 'store'])->name('exceptions.store');
    Route::patch('/exceptions/{exception}', [ExceptionController::class, 'update'])->name('exceptions.update');
    // Exceptions list: staff see all, customers only those of their own shipments (scoped in the controller)
    Route::get('/exceptions', [ExceptionController::class, 'index'])->name('exceptions.index');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    // JSON endpoints used by the Blade pages (Fetch API, session auth)
    Route::prefix('ajax')->group(function () {
        Route::get('/dashboard', DashboardJson::class)->name('ajax.dashboard');
        Route::get('/geocode', GeocodeController::class)->name('ajax.geocode');
        Route::get('/reverse-geocode', ReverseGeocodeController::class)->name('ajax.reverse');
        Route::get('/shipments/{shipment}/weather', WeatherController::class)->name('ajax.weather');
        Route::get('/shipments/{shipment}/map', [TrackingJson::class, 'map'])->name('ajax.map');
    });

    Route::middleware('role:admin,operator')->group(function () {
        Route::get('/carriers', [CarrierController::class, 'index'])->name('carriers.index');
        Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');
    });

    Route::middleware('role:admin')->group(function () {
        Route::post('/carriers', [CarrierController::class, 'store'])->name('carriers.store');
        Route::put('/carriers/{carrier}', [CarrierController::class, 'update'])->name('carriers.update');
        Route::delete('/carriers/{carrier}', [CarrierController::class, 'destroy'])->name('carriers.destroy');

        Route::post('/locations', [LocationController::class, 'store'])->name('locations.store');
        Route::put('/locations/{location}', [LocationController::class, 'update'])->name('locations.update');
        Route::delete('/locations/{location}', [LocationController::class, 'destroy'])->name('locations.destroy');

        Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users');
        Route::post('/admin/users', [UserController::class, 'store'])->name('admin.users.store');
        Route::patch('/admin/users/{user}', [UserController::class, 'update'])->name('admin.users.update');
        Route::put('/admin/users/{user}/details', [UserController::class, 'details'])->name('admin.users.details');
        Route::put('/admin/users/{user}/password', [UserController::class, 'password'])->name('admin.users.password');
        Route::get('/admin/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit');
        Route::get('/admin/settings', [SettingController::class, 'edit'])->name('admin.settings');
    });
});
