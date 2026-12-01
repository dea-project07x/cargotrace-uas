<?php

use App\Http\Controllers\Web\Admin\AuditLogController;
use App\Http\Controllers\Web\Admin\CarrierController as AdminCarrierController;
use App\Http\Controllers\Web\Admin\LocationController as AdminLocationController;
use App\Http\Controllers\Web\Admin\MasterDataController as AdminMasterDataController;
use App\Http\Controllers\Web\Admin\UserController as AdminUserController;
use App\Http\Controllers\Web\Auth\LoginController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\ExceptionController;
use App\Http\Controllers\Web\LocaleController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\ShipmentController;
use App\Http\Controllers\Web\ShipmentExceptionController;
use App\Http\Controllers\Web\ShipmentTrackingController;
use App\Http\Controllers\Web\TrackingMapController;
use Illuminate\Support\Facades\Route;

// The live world map is the home page.
Route::redirect('/', '/tracking');
Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
    Route::get('/dashboard/data', [DashboardController::class, 'data'])->name('dashboard.data');
    Route::get('/dashboard/weather', [DashboardController::class, 'weather'])->middleware('throttle:30,1')->name('dashboard.weather');

    // "create" must be declared before "{shipment}" so it is not treated as an id.
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/shipments/create', [ShipmentController::class, 'create'])->name('shipments.create');
    Route::post('/shipments', [ShipmentController::class, 'store'])->name('shipments.store');
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show');
    Route::get('/shipments/{shipment}/edit', [ShipmentController::class, 'edit'])->name('shipments.edit');
    Route::put('/shipments/{shipment}', [ShipmentController::class, 'update'])->name('shipments.update');
    Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])->name('shipments.destroy');

    Route::post('/shipments/{shipment}/tracking', [ShipmentTrackingController::class, 'store'])->name('shipments.tracking.store');
    Route::post('/shipments/{shipment}/exceptions', [ShipmentExceptionController::class, 'store'])->name('shipments.exceptions.store');
    Route::get('/exceptions', [ExceptionController::class, 'index'])->name('exceptions.index');
    Route::patch('/exceptions/{exception}', [ExceptionController::class, 'update'])->name('exceptions.update');

    Route::get('/tracking', [TrackingMapController::class, 'index'])->name('tracking.index');
    Route::get('/tracking/data', [TrackingMapController::class, 'data'])->name('tracking.data');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    // Admin area (each controller guards itself with a Gate via "can:" middleware)
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('master-data', [AdminMasterDataController::class, 'index'])->name('master-data.index');
        Route::resource('carriers', AdminCarrierController::class)->except(['show']);
        Route::resource('locations', AdminLocationController::class)->except(['show']);
        Route::resource('users', AdminUserController::class)->except(['show']); 
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });
});
