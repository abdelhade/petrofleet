<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', function () {
    return view('login');
})->name('login');

$downloadApk = function (string $fileName, string $downloadName) {
    $path = base_path('releases/'.$fileName);
    abort_unless(is_file($path), 404);

    return response()->download(
        $path,
        $downloadName,
        [
            'Content-Type' => 'application/vnd.android.package-archive',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]
    );
};

Route::get('/downloads/petrofleet-worker.apk', fn () => $downloadApk(
    'petrofleet-worker-release.apk',
    'petrofleet-worker.apk'
))->name('download.worker-app');

Route::get('/downloads/petrofleet-manager.apk', fn () => $downloadApk(
    'petrofleet-manager-release.apk',
    'petrofleet-manager.apk'
))->name('download.manager-app');

Route::get('/downloads/petrofleet-company.apk', fn () => $downloadApk(
    'petrofleet-company-release.apk',
    'petrofleet-company.apk'
))->name('download.company-app');

Route::get('/downloads/petrofleet-all.apk', fn () => $downloadApk(
    'petrofleet-all-release.apk',
    'petrofleet-all.apk'
))->name('download.all-app');

Route::post('/login', [AuthController::class, 'webLogin'])->middleware('throttle:10,1');

Route::get('/dashboard', function () {
    if (auth()->user()?->hasRole('super_admin')) {
        return redirect('/admin');
    }

    return view('dashboard');
})->middleware(['auth', 'permission:transaction.view']);

Route::middleware('auth')->group(function () {
    Route::view('/settings', 'settings')->name('settings');

    Route::middleware(['role:super_admin', 'permission:admin.manage'])->prefix('admin')->group(function () {
        Route::view('/', 'admin.index');
        Route::view('/companies', 'crud.resource', ['title' => 'إدارة الشركات', 'resource' => 'companies']);
        Route::view('/companies/archived', 'crud.resource', [
            'title' => 'الشركات المؤرشفة',
            'resource' => 'companies',
            'archived' => true,
        ]);
        Route::get('/companies/{companyId}', fn ($companyId) => view('dashboard', ['companyId' => $companyId]))
            ->middleware('permission:transaction.view');
        Route::get('/companies/{companyId}/statement', fn ($companyId) => view('admin.company-statement', ['companyId' => $companyId]))
            ->middleware('permission:ledger.view');
        Route::view('/workers', 'crud.resource', ['title' => 'إدارة العمال', 'resource' => 'workers']);
        Route::get('/workers/{workerId}/statement', fn ($workerId) => view('admin.worker-statement', ['workerId' => $workerId]));
        Route::view('/stations', 'crud.resource', ['title' => 'إدارة المحطات', 'resource' => 'stations']);
        Route::view('/users', 'crud.resource', ['title' => 'إدارة المستخدمين', 'resource' => 'users']);
        Route::view('/users/create', 'admin.user-form', ['mode' => 'create']);
        Route::get('/users/{id}/edit', fn ($id) => view('admin.user-form', ['mode' => 'edit', 'userId' => (int) $id]));
        Route::view('/users/archived', 'crud.resource', [
            'title' => 'المستخدمون المؤرشفون',
            'resource' => 'users',
            'archived' => true,
        ]);
        Route::view('/vehicles', 'crud.resource', ['title' => 'إدارة المركبات', 'resource' => 'vehicles']);
        Route::view('/drivers', 'crud.resource', ['title' => 'إدارة السائقين', 'resource' => 'drivers']);
        Route::view('/fuel-types', 'crud.resource', ['title' => 'أنواع الوقود والأسعار', 'resource' => 'fuel-types']);
        Route::view('/audit-logs', 'crud.resource', ['title' => 'سجل التدقيق', 'resource' => 'audit-logs']);
        Route::view('/shifts', 'admin.shifts', ['title' => 'إدارة الشيفتات']);
        Route::view('/transactions', 'admin.transactions', ['title' => 'سجل التفويلات']);
    });

    Route::middleware([
        'role:company_admin,super_admin',
        'permission:company.manage',
        'scope.tenant',
    ])->prefix('company')->group(function () {
        Route::view('/vehicles', 'crud.resource', ['title' => 'مركبات الشركة', 'resource' => 'vehicles']);
        Route::view('/drivers', 'crud.resource', ['title' => 'سائقو الشركة', 'resource' => 'drivers']);
        Route::view('/cards', 'crud.resource', ['title' => 'بطاقات NFC', 'resource' => 'cards']);
        Route::view('/wallet', 'crud.resource', ['title' => 'محفظة الشركة', 'resource' => 'wallet']);
        Route::view('/transactions', 'crud.resource', ['title' => 'معاملات الشركة', 'resource' => 'transactions']);
        Route::view('/statement', 'admin.company-statement', ['title' => 'كشف الحساب']);
    });

    Route::middleware([
        'role:attendant,worker,station_admin,super_admin',
        'permission:worker.operate',
    ])->prefix('station')->group(function () {
        Route::view('/dashboard', 'crud.resource', ['title' => 'لوحة المحطة', 'resource' => 'station-dashboard']);
        Route::view('/workers', 'crud.resource', ['title' => 'عمال المحطة', 'resource' => 'station-workers']);
        Route::view('/devices', 'crud.resource', ['title' => 'أجهزة POS', 'resource' => 'station-devices']);
    });

    Route::middleware([
        'role:attendant,worker,station_admin,super_admin',
        'permission:worker.operate',
    ])->prefix('worker')->group(function () {
        Route::view('/app', 'worker.app')->name('worker.app');
        Route::view('/shift', 'crud.resource', ['title' => 'الشيفت وPOS', 'resource' => 'worker-shift']);
        Route::view('/history', 'crud.resource', ['title' => 'سجل العامل', 'resource' => 'worker-history']);
    });

    Route::post('/logout', function () {
        Illuminate\Support\Facades\Auth::guard('web')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect('/login');
    });
});
