<?php

use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\KioskController;
use App\Http\Controllers\Api\V1\RouteScheduleController;
use App\Http\Controllers\Api\V1\TechnicianController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/kiosk')
    ->middleware(['kiosk.auth'])
    ->group(function (): void {
        Route::get('/bootstrap', [KioskController::class, 'bootstrap']);
        Route::post('/heartbeat', [KioskController::class, 'heartbeat']);

        Route::middleware(['kiosk.operational'])->group(function (): void {
            Route::get('/routes', [RouteScheduleController::class, 'routes']);
            Route::get('/schedules', [RouteScheduleController::class, 'schedules']);

            Route::post('/bookings/lock', [BookingController::class, 'lock']);
            Route::get('/bookings/{booking_code}/status', [BookingController::class, 'status']);
            Route::post('/bookings/{booking_code}/confirm', [BookingController::class, 'confirm']);
            Route::post('/bookings/{booking_code}/cancel', [BookingController::class, 'cancel']);
            Route::post('/bookings/{booking_code}/printed', [BookingController::class, 'printed']);
        });

        Route::prefix('technician')->group(function (): void {
            Route::post('/auth', [TechnicianController::class, 'auth']);

            Route::middleware(['kiosk.tech'])->group(function (): void {
                Route::patch('/config', [TechnicianController::class, 'updateConfig']);
                Route::post('/maintenance-log', [TechnicianController::class, 'maintenanceLog']);
            });
        });
    });
