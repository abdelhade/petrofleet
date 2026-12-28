<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\FuelingController;
use App\Http\Controllers\WorkerController;
use App\Http\Controllers\StationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\DriverController;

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
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/driver/login', [DriverController::class, 'login'])->middleware('throttle:10,1');

    // Protected Routes (Sanctum)
    Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::patch('/auth/profile', [AuthController::class, 'updateProfile']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/auth/change-password', [AuthController::class, 'changePassword']);
        Route::get('/auth/mfa/setup', [AuthController::class, 'mfaSetup']);
        Route::post('/auth/mfa/enable', [AuthController::class, 'mfaEnable']);
        Route::post('/auth/mfa/disable', [AuthController::class, 'mfaDisable']);
        Route::post('/auth/revoke-tokens', [NotificationController::class, 'revokeTokens']);
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::patch('/notifications/{id}/read', [NotificationController::class, 'markRead']);
        Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);
        Route::delete('/notifications', [NotificationController::class, 'destroyRead']);

        Route::middleware('driver.auth')->prefix('driver')->group(function () {
            Route::post('/logout', [DriverController::class, 'logout']);
            Route::get('/dashboard', [DriverController::class, 'dashboard']);
            Route::get('/transactions', [DriverController::class, 'transactions']);
        });
        Route::get('/reports/export.csv', [ReportController::class, 'export'])
            ->middleware('permission:transaction.view');

        // 1. Super Admin Module
        Route::middleware(['role:super_admin', 'permission:admin.manage'])->prefix('super-admin')->group(function () {
            Route::get('/dashboard', [SuperAdminController::class, 'dashboard']);
            Route::get('/companies', [SuperAdminController::class, 'companies']);
            Route::get('/companies/archived', [SuperAdminController::class, 'archivedCompanies']);
            Route::get('/companies/{id}', [SuperAdminController::class, 'showCompany']);
            Route::post('/companies', [SuperAdminController::class, 'storeCompany']);
            Route::patch('/companies/{id}', [SuperAdminController::class, 'updateCompany']);
            Route::delete('/companies/{id}', [SuperAdminController::class, 'archiveCompany']);
            Route::post('/companies/{id}/restore', [SuperAdminController::class, 'restoreCompany']);
            Route::delete('/companies/{id}/force', [SuperAdminController::class, 'forceDeleteCompany']);
            Route::post('/companies/{id}/deposit', [SuperAdminController::class, 'deposit']);
            Route::put('/companies/{id}/fuel-prices', [SuperAdminController::class, 'updateFuelPrices']);

            Route::get('/stations', [SuperAdminController::class, 'stations']);
            Route::post('/stations', [SuperAdminController::class, 'storeStation']);
            Route::patch('/stations/{id}', [SuperAdminController::class, 'updateStation']);
            Route::post('/attendants', [SuperAdminController::class, 'storeAttendant']);
            Route::get('/workers', [SuperAdminController::class, 'workers']);
            Route::get('/workers/{id}/statement', [SuperAdminController::class, 'workerStatement']);
            Route::post('/workers', [SuperAdminController::class, 'storeWorker']);
            Route::patch('/workers/{id}', [SuperAdminController::class, 'updateWorker']);
            Route::delete('/workers/{id}', [SuperAdminController::class, 'destroyWorker']);
            Route::get('/stations/{id}/devices', [SuperAdminController::class, 'stationDevices']);
            Route::post('/stations/{id}/devices', [SuperAdminController::class, 'storeStationDevice']);
            Route::patch('/stations/{stationId}/devices/{deviceId}', [SuperAdminController::class, 'updateStationDevice']);
            Route::post('/devices', [SuperAdminController::class, 'storeDevice']);
            Route::patch('/devices/{id}', [SuperAdminController::class, 'updateDevice']);
            Route::get('/vehicles', [SuperAdminController::class, 'vehicles']);
            Route::post('/vehicles', [SuperAdminController::class, 'storeVehicle']);
            Route::patch('/vehicles/{id}', [SuperAdminController::class, 'updateVehicle']);
            Route::get('/drivers', [SuperAdminController::class, 'drivers']);
            Route::post('/drivers', [SuperAdminController::class, 'storeDriver']);
            Route::patch('/drivers/{id}', [SuperAdminController::class, 'updateDriver']);
            Route::get('/users', [SuperAdminController::class, 'users']);
            Route::get('/users/archived', [SuperAdminController::class, 'archivedUsers']);
            Route::get('/permissions', [SuperAdminController::class, 'permissions']);
            Route::get('/users/{id}', [SuperAdminController::class, 'showUser']);
            Route::post('/users', [SuperAdminController::class, 'storeUser']);
            Route::patch('/users/{id}', [SuperAdminController::class, 'updateUser']);
            Route::delete('/users/{id}', [SuperAdminController::class, 'archiveUser']);
            Route::post('/users/{id}/restore', [SuperAdminController::class, 'restoreUser']);
            Route::post('/users/{id}/reset-password', [SuperAdminController::class, 'resetUserPassword']);
            Route::get('/audit-logs', [SuperAdminController::class, 'auditLogs']);

            Route::get('/fuel-types', [SuperAdminController::class, 'fuelTypes']);
            Route::post('/fuel-types', [SuperAdminController::class, 'storeFuelType']);
            Route::put('/fuel-types/{id}', [SuperAdminController::class, 'updateFuelPrice']);

            Route::get('/transactions', [SuperAdminController::class, 'transactions']);
            Route::post('/transactions/{id}/reverse', [SuperAdminController::class, 'reverseTransaction']);
            Route::get('/shifts', [SuperAdminController::class, 'shifts']);
            Route::post('/shifts/start', [SuperAdminController::class, 'startShift']);
            Route::post('/shifts/{id}/end', [SuperAdminController::class, 'endShift']);
            Route::get('/reconciliation', [SuperAdminController::class, 'reconciliation']);
            Route::get('/companies/{id}/statement', [SuperAdminController::class, 'companyStatement']);
            Route::get('/reports', [ReportController::class, 'superAdmin']);
        });

        // 2. Company Module
        Route::middleware([
            'role:company_admin,super_admin',
            'permission:company.manage',
            'scope.tenant',
        ])->prefix('company')->group(function () {
            Route::get('/dashboard', [CompanyController::class, 'dashboard'])->middleware('permission:company.manage');
            Route::get('/fuel-types', [CompanyController::class, 'fuelTypes'])->middleware('permission:vehicle.manage');
            Route::get('/vehicles', [CompanyController::class, 'vehicles'])->middleware('permission:vehicle.manage');
            Route::post('/vehicles', [CompanyController::class, 'storeVehicle'])->middleware('permission:vehicle.manage');
            Route::patch('/vehicles/{id}', [CompanyController::class, 'updateVehicle'])->middleware('permission:vehicle.manage');
            Route::post('/vehicles/{id}/nfc-tag', [CompanyController::class, 'pairNfcTag'])->middleware('permission:nfc.manage');
            Route::put('/vehicles/{id}/policy', [CompanyController::class, 'updateVehiclePolicy'])->middleware('permission:vehicle.manage');
            Route::get('/cards', [CompanyController::class, 'cards'])->middleware('permission:nfc.manage');
            Route::post('/cards', [CompanyController::class, 'storeCard'])->middleware('permission:nfc.manage');
            Route::patch('/cards/{id}', [CompanyController::class, 'updateCard'])->middleware('permission:nfc.manage');
            Route::get('/qr-codes', [CompanyController::class, 'qrCodes'])->middleware('permission:nfc.manage');

            Route::get('/drivers', [CompanyController::class, 'drivers'])->middleware('permission:driver.manage');
            Route::post('/drivers', [CompanyController::class, 'storeDriver'])->middleware('permission:driver.manage');
            Route::patch('/drivers/{id}', [CompanyController::class, 'updateDriver'])->middleware('permission:driver.manage');
            Route::patch('/drivers/{id}/reset-pin', [CompanyController::class, 'resetDriverPin'])->middleware('permission:driver.manage');

            Route::get('/transactions', [CompanyController::class, 'transactions'])->middleware('permission:transaction.view');
            Route::get('/ledger', [CompanyController::class, 'ledger'])->middleware('permission:ledger.view');
            Route::get('/statement', [CompanyController::class, 'statement'])->middleware('permission:ledger.view');
            Route::get('/wallet', [CompanyController::class, 'wallet'])->middleware('permission:ledger.view');
            Route::get('/reports', [ReportController::class, 'company'])->middleware('permission:report.view');
            Route::post('/bulk-import', [CompanyController::class, 'bulkImport'])->middleware('permission:company.manage');
        });

        // 3. Station Attendant & Fueling Engine Module
        Route::middleware([
            'role:attendant,worker,station_admin,super_admin',
            'permission:worker.operate',
        ])->prefix('fueling')->group(function () {
            Route::post('/verify-tag', [FuelingController::class, 'verifyTag']);
            Route::post('/verify-vehicle', [FuelingController::class, 'verifyVehicle']);
            Route::get('/vehicles/search', [FuelingController::class, 'searchVehicles']);
            Route::post('/confirm', [FuelingController::class, 'confirm']);
        });

        Route::middleware([
            'role:attendant,worker,station_admin,super_admin',
            'permission:worker.operate',
        ])->prefix('worker')->group(function () {
            Route::get('/shift', [WorkerController::class, 'activeShift']);
            Route::post('/shift/start', [WorkerController::class, 'startShift']);
            Route::post('/shift/end', [WorkerController::class, 'endShift']);
            Route::get('/shift/summary', [WorkerController::class, 'shiftSummary']);
            Route::get('/history', [WorkerController::class, 'history']);
            Route::get('/pos/receipt/{id}', [WorkerController::class, 'receipt']);
        });

        Route::middleware([
            'role:attendant,worker,station_admin,super_admin',
            'permission:worker.operate',
        ])->prefix('station')->group(function () {
            Route::get('/dashboard', [StationController::class, 'dashboard']);
            Route::get('/workers', [StationController::class, 'workers']);
            Route::get('/companies', [StationController::class, 'companies']);
            Route::get('/transactions', [StationController::class, 'transactions']);
            Route::get('/devices', [StationController::class, 'devices']);
            Route::get('/reports', [ReportController::class, 'station']);
        });

    });

});
