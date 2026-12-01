<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\FuelingController;

Route::prefix('v1')->group(function () {

    // Health Check
    Route::get('/health', function () {
        try {
            DB::select('SELECT 1');
            return response()->json([
                'status' => 'UP',
                'service' => 'PetroFleet Laravel API',
                'database' => 'CONNECTED',
                'timestamp' => now()->toIso8601String(),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'ERROR', 'error' => $e->getMessage()], 500);
        }
    });
    
    // Public Authentication
    Route::post('/auth/login', [AuthController::class, 'login']);

    // Protected Routes (Sanctum)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);

        // 1. Super Admin Module
        Route::middleware('role:super_admin')->prefix('super-admin')->group(function () {
            Route::get('/dashboard', [SuperAdminController::class, 'dashboard']);
            Route::get('/companies', [SuperAdminController::class, 'companies']);
            Route::post('/companies', [SuperAdminController::class, 'storeCompany']);
            Route::patch('/companies/{id}', [SuperAdminController::class, 'updateCompany']);
            Route::post('/companies/{id}/deposit', [SuperAdminController::class, 'deposit']);

            Route::get('/stations', [SuperAdminController::class, 'stations']);
            Route::post('/stations', [SuperAdminController::class, 'storeStation']);
            Route::post('/attendants', [SuperAdminController::class, 'storeAttendant']);

            Route::get('/fuel-types', [SuperAdminController::class, 'fuelTypes']);
            Route::put('/fuel-types/{id}', [SuperAdminController::class, 'updateFuelPrice']);

            Route::get('/transactions', [SuperAdminController::class, 'transactions']);
        });

        // 2. Company Module
        Route::middleware(['role:company_admin,super_admin', 'scope.tenant'])->prefix('company')->group(function () {
            Route::get('/dashboard', [CompanyController::class, 'dashboard']);
            Route::get('/vehicles', [CompanyController::class, 'vehicles']);
            Route::post('/vehicles', [CompanyController::class, 'storeVehicle']);
            Route::post('/vehicles/{id}/nfc-tag', [CompanyController::class, 'pairNfcTag']);

            Route::get('/drivers', [CompanyController::class, 'drivers']);
            Route::post('/drivers', [CompanyController::class, 'storeDriver']);
            Route::patch('/drivers/{id}/reset-pin', [CompanyController::class, 'resetDriverPin']);

            Route::get('/transactions', [CompanyController::class, 'transactions']);
            Route::get('/ledger', [CompanyController::class, 'ledger']);
            Route::post('/bulk-import', [CompanyController::class, 'bulkImport']);
        });

        // 3. Station Attendant & Fueling Engine Module
        Route::middleware('role:attendant,super_admin')->prefix('fueling')->group(function () {
            Route::post('/verify-tag', [FuelingController::class, 'verifyTag']);
            Route::post('/confirm', [FuelingController::class, 'confirm']);
        });

    });

});
