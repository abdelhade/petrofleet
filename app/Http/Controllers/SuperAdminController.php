<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Driver;
use App\Models\Station;
use App\Models\User;
use App\Models\FuelType;
use App\Models\FuelPriceHistory;
use App\Models\FuelTransaction;
use App\Models\LedgerEntry;
use App\Models\Vehicle;
use App\Models\AuditLog;
use App\Models\CompanyFuelPrice;
use App\Models\PosDevice;
use App\Models\WorkerShift;
use App\Services\TransactionService;
use App\Services\StatementService;
use App\Services\AuditService;
use App\Services\NotificationService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class SuperAdminController extends Controller
{
    /**
     * Dashboard Overview KPIs
     */
    public function dashboard()
    {
        $companiesCount = Company::count();
        $activeCompanies = Company::where('status', 'active')->count();
        $stationsCount = Station::where('status', 'active')->count();
        $vehiclesCount = Vehicle::where('status', 'active')->count();

        $todayStats = FuelTransaction::whereDate('created_at', today())
            ->where('status', 'completed')
            ->selectRaw('COUNT(*) as tx_count, COALESCE(SUM(liters), 0) as total_liters, COALESCE(SUM(total_amount), 0) as total_revenue, SUM(CASE WHEN is_flagged = 1 THEN 1 ELSE 0 END) as flagged_count')
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'companies' => [
                    'total_companies' => $companiesCount,
                    'active_companies' => $activeCompanies,
                ],
                'stations' => $stationsCount,
                'vehicles' => $vehiclesCount,
                'today' => [
                    'tx_count_today' => $todayStats->tx_count ?? 0,
                    'liters_today' => (float) ($todayStats->total_liters ?? 0),
                    'revenue_today' => (float) ($todayStats->total_revenue ?? 0),
                    'flagged_today' => (int) ($todayStats->flagged_count ?? 0),
                ]
            ]
        ]);
    }

    /**
     * List all Companies
     */
    public function companies()
    {
        $companies = Company::withCount(['vehicles', 'drivers'])
            ->with([
                'users' => function ($q) {
                    $q->where('role', 'company_admin');
                },
                'fuelPrices.fuelType',
            ])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($c) {
                return [
                    'id'             => $c->id,
                    'name'           => $c->name,
                    'tax_number'     => $c->tax_number,
                    'billing_type'   => $c->billing_type,
                    'balance'        => $c->balance,
                    'credit_limit'   => $c->credit_limit,
                    'status'         => $c->status,
                    'vehicle_count'  => $c->vehicles_count,
                    'driver_count'   => $c->drivers_count,
                    'admin_username' => $c->users->first()?->username,
                    'fuel_prices'    => $c->fuelPrices->map(fn ($fp) => [
                        'fuel_type_id'   => $fp->fuel_type_id,
                        'fuel_type_name' => $fp->fuelType?->name,
                        'price_per_liter'=> (float) $fp->price_per_liter,
                    ]),
                ];
            });

        return response()->json(['success' => true, 'data' => $companies]);
    }

    public function archivedCompanies()
    {
        $companies = Company::onlyTrashed()
            ->withCount(['vehicles', 'drivers', 'users', 'transactions', 'ledgerEntries'])
            ->with(['users' => function ($q) {
                $q->where('role', 'company_admin');
            }])
            ->orderByDesc('deleted_at')
            ->get()
            ->map(function ($company) {
                $blockingRelations = $company->vehicles_count
                    + $company->drivers_count
                    + $company->transactions_count
                    + $company->ledger_entries_count;

                return [
                    'id' => $company->id,
                    'name' => $company->name,
                    'tax_number' => $company->tax_number,
                    'billing_type' => $company->billing_type,
                    'balance' => $company->balance,
                    'credit_limit' => $company->credit_limit,
                    'status' => $company->status,
                    'archived_at' => $company->deleted_at,
                    'vehicle_count' => $company->vehicles_count,
                    'driver_count' => $company->drivers_count,
                    'user_count' => $company->users_count,
                    'transaction_count' => $company->transactions_count,
                    'ledger_count' => $company->ledger_entries_count,
                    'can_force_delete' => $blockingRelations === 0,
                    'admin_username' => $company->users->first()?->username,
                ];
            });

        return response()->json(['success' => true, 'data' => $companies]);
    }

    public function archiveCompany(Request $request, $id)
    {
        DB::transaction(function () use ($request, $id) {
            $company = Company::lockForUpdate()->findOrFail($id);
            $company->delete();

            AuditService::record($request, 'company.archived', 'company', $company->id, [
                'name' => $company->name,
                'balance' => $company->balance,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'تم حذف الشركة إلى الأرشيف مع الاحتفاظ ببياناتها المالية والتشغيلية',
        ]);
    }

    public function restoreCompany(Request $request, $id)
    {
        DB::transaction(function () use ($request, $id) {
            $company = Company::onlyTrashed()->lockForUpdate()->findOrFail($id);
            $company->restore();

            AuditService::record($request, 'company.restored', 'company', $company->id, [
                'name' => $company->name,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'تمت استعادة الشركة وبياناتها بنجاح',
        ]);
    }

    public function forceDeleteCompany(Request $request, $id)
    {
        $company = Company::onlyTrashed()->findOrFail($id);
        $blockers = $this->companyForceDeleteBlockers($company);

        if ($blockers !== []) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن المسح النهائي لأن الشركة ما زالت مرتبطة بـ '.implode(' و ', $blockers).'.',
            ], 422);
        }

        DB::transaction(function () use ($request, $company) {
            $users = User::withTrashed()->where('company_id', $company->id)->get();
            foreach ($users as $user) {
                $user->tokens()->delete();
                $user->notifications()->delete();
                $user->syncRoles([]);
                $user->forceDelete();
            }

            AuditService::record($request, 'company.force_deleted', 'company', $company->id, [
                'name' => $company->name,
            ]);

            $company->forceDelete();
        });

        return response()->json([
            'success' => true,
            'message' => 'تم المسح النهائي للشركة بنجاح',
        ]);
    }

    /**
     * @return list<string>
     */
    private function companyForceDeleteBlockers(Company $company): array
    {
        $counts = [
            'المركبات' => $company->vehicles()->count(),
            'السائقون' => $company->drivers()->count(),
            'المعاملات' => $company->transactions()->count(),
            'القيود المالية' => $company->ledgerEntries()->count(),
        ];

        $blockers = [];
        foreach ($counts as $label => $count) {
            if ($count > 0) {
                $blockers[] = $label.' ('.$count.')';
            }
        }

        return $blockers;
    }

    /**
     * Show single Company full details (profile, vehicles, drivers, transactions, ledger)
     */
    public function showCompany($id)
    {
        $company = Company::withTrashed()->with(['users' => function ($q) {
            $q->where('role', 'company_admin');
        }])->findOrFail($id);

        $adminUser = $company->users->first();

        $vehicles = Vehicle::with(['fuelType', 'nfcTag'])
            ->where('company_id', $company->id)
            ->withSum(['transactions as consumed_month_liters' => function ($q) {
                $q->whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)
                    ->where('status', 'completed');
            }], 'liters')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn($v) => [
                'id' => $v->id,
                'plate_number' => $v->plate_number,
                'model' => $v->model,
                'fuel_type_id' => $v->fuel_type_id,
                'fuel_name' => $v->fuelType?->name,
                'price_per_liter' => $v->fuelType?->price_per_liter,
                'tag_uid' => $v->nfcTag?->tag_uid,
                'max_liters_per_tx' => $v->max_liters_per_tx,
                'daily_limit_liters' => $v->daily_limit_liters,
                'monthly_limit_liters' => $v->monthly_limit_liters,
                'consumed_month_liters' => (float) ($v->consumed_month_liters ?? 0),
                'status' => $v->status,
            ]);

        $drivers = Driver::withCount('transactions as total_trips')
            ->where('company_id', $company->id)
            ->orderBy('id', 'desc')
            ->get()
            ->map(fn($d) => [
                'id' => $d->id,
                'name' => $d->name,
                'phone' => $d->phone,
                'national_id' => $d->national_id,
                'is_locked' => $d->locked_until && $d->locked_until > now(),
                'locked_until' => $d->locked_until,
                'total_trips' => $d->total_trips,
                'status' => $d->status,
            ]);

        $transactions = FuelTransaction::with(['station', 'vehicle', 'driver', 'fuelType'])
            ->where('company_id', $company->id)
            ->orderBy('created_at', 'desc')
            ->limit(25)
            ->get()
            ->map(fn($tx) => [
                'id' => $tx->id,
                'transaction_code' => $tx->transaction_code,
                'created_at' => $tx->created_at,
                'station_name' => $tx->station?->name,
                'plate_number' => $tx->vehicle?->plate_number,
                'driver_name' => $tx->driver?->name,
                'fuel_type_name' => $tx->fuelType?->name,
                'liters' => $tx->liters,
                'total_amount' => $tx->total_amount,
                'is_flagged' => $tx->is_flagged,
            ]);

        $ledger = LedgerEntry::with('transaction')
            ->where('company_id', $company->id)
            ->orderBy('created_at', 'desc')
            ->limit(25)
            ->get()
            ->map(fn($l) => [
                'id' => $l->id,
                'created_at' => $l->created_at,
                'entry_type' => $l->entry_type,
                'amount' => $l->amount,
                'balance_after' => $l->balance_after,
                'description' => $l->description,
                'transaction_code' => $l->transaction?->transaction_code,
            ]);

        $monthUsage = FuelTransaction::where('company_id', $company->id)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->where('status', 'completed')
            ->selectRaw('COALESCE(SUM(liters), 0) as total_liters, COALESCE(SUM(total_amount), 0) as total_cost, COUNT(*) as tx_count')
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'company' => [
                    'id'           => $company->id,
                    'name'         => $company->name,
                    'tax_number'   => $company->tax_number,
                    'billing_type' => $company->billing_type,
                    'balance'      => $company->balance,
                    'credit_limit' => $company->credit_limit,
                    'status'       => $company->status,
                    'is_archived'  => $company->trashed(),
                    'created_at'   => $company->created_at,
                    'admin_username' => $adminUser?->username,
                    'admin_name'     => $adminUser?->full_name,
                    'admin_phone'    => $adminUser?->phone,
                    'fuel_prices'    => CompanyFuelPrice::with('fuelType')
                        ->where('company_id', $company->id)
                        ->get()
                        ->map(fn ($fp) => [
                            'fuel_type_id'   => $fp->fuel_type_id,
                            'fuel_type_name' => $fp->fuelType?->name,
                            'price_per_liter'=> (float) $fp->price_per_liter,
                        ]),
                ],
                'stats' => [
                    'vehicles_count' => $vehicles->count(),
                    'active_nfc_tags' => $vehicles->whereNotNull('tag_uid')->count(),
                    'drivers_count' => $drivers->count(),
                    'month_liters' => (float) ($monthUsage->total_liters ?? 0),
                    'month_cost' => (float) ($monthUsage->total_cost ?? 0),
                    'month_tx_count' => (int) ($monthUsage->tx_count ?? 0),
                ],
                'vehicles' => $vehicles,
                'drivers' => $drivers,
                'transactions' => $transactions,
                'ledger' => $ledger,
            ],
        ]);
    }

    /**
     * Store New Company & Default Admin
     */
    public function storeCompany(Request $request)
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'admin_username' => trim((string) $request->input('admin_username')),
        ]);

        $request->validate([
            'name'            => 'required|string|max:150',
            'admin_username'  => 'required|string',
            'admin_password'  => 'required|string|min:6',
            'billing_type'    => 'nullable|in:prepaid,postpaid',
            'initial_balance' => 'nullable|numeric',
            'credit_limit'    => 'nullable|numeric',
            'fuel_prices'     => 'nullable|array',
            'fuel_prices.*.fuel_type_id'    => 'required_with:fuel_prices|integer|exists:fuel_types,id',
            'fuel_prices.*.price_per_liter' => 'required_with:fuel_prices|numeric|min:0.01',
        ], [
            'name.required'           => 'اسم الشركة مطلوب',
            'admin_username.required' => 'اسم مستخدم المدير مطلوب',
            'admin_password.required' => 'كلمة مرور المدير مطلوبة',
            'admin_password.min'      => 'كلمة مرور المدير يجب ألا تقل عن 6 أحرف',
        ]);

        $existingCompany = Company::withTrashed()->where('name', $request->name)->first();
        if ($existingCompany) {
            return response()->json([
                'success' => false,
                'message' => $existingCompany->trashed()
                    ? 'هذه الشركة موجودة في الأرشيف. افتح صفحة الشركات المؤرشفة ثم اضغط استعادة.'
                    : 'اسم الشركة مستخدم بالفعل. اختر اسماً آخر.',
            ], 422);
        }

        if ($conflict = $this->usernameConflictResponse($request->admin_username)) {
            return $conflict;
        }

        try {
            return DB::transaction(function () use ($request) {
            $company = Company::create([
                'name'         => trim($request->name),
                'tax_number'   => $request->tax_number,
                'billing_type' => $request->billing_type ?? 'prepaid',
                'balance'      => $request->initial_balance ?? 0.00,
                'credit_limit' => $request->credit_limit ?? 0.00,
                'status'       => 'active',
            ]);

            User::createWithCredentials([
                'role'          => 'company_admin',
                'company_id'    => $company->id,
                'username'      => trim($request->admin_username),
                'password_hash' => Hash::make($request->admin_password),
                'full_name'     => $request->admin_name ?? "مسؤول {$company->name}",
                'phone'         => $request->admin_phone,
                'status'        => 'active',
            ]);

            // أسعار الوقود الخاصة بالشركة
            if ($request->filled('fuel_prices') && is_array($request->fuel_prices)) {
                foreach ($request->fuel_prices as $fp) {
                    if (empty($fp['fuel_type_id']) || empty($fp['price_per_liter'])) {
                        continue;
                    }
                    CompanyFuelPrice::updateOrCreate(
                        ['company_id' => $company->id, 'fuel_type_id' => (int) $fp['fuel_type_id']],
                        ['price_per_liter' => (float) $fp['price_per_liter']]
                    );
                }
            }

            if ((float) ($request->initial_balance ?? 0) > 0) {
                LedgerEntry::create([
                    'company_id'   => $company->id,
                    'entry_type'   => 'credit',
                    'amount'       => $request->initial_balance,
                    'balance_after'=> $request->initial_balance,
                    'description'  => 'رصيد افتتاحي عند تكويد الشركة',
                    'created_by'   => $request->user()->id,
                ]);
            }

            AuditService::record(
                $request,
                'company.created',
                'company',
                $company->id,
                ['name' => $company->name, 'billing_type' => $company->billing_type]
            );

            // ---- إشعارات ----
            $creatorName = $request->user()->full_name ?? $request->user()->username ?? 'مدير النظام';
            NotificationService::notifyNewCompanyRegistered($company, $creatorName);

            return response()->json([
                'success' => true,
                'message' => 'تم إنشاء الشركة وتكويد حساب مدير الأسطول بنجاح',
                'companyId' => $company->id,
            ]);
            });
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() === '23000') {
                return response()->json([
                    'success' => false,
                    'message' => 'اسم الشركة أو اسم مستخدم المدير مستخدم بالفعل.',
                ], 422);
            }

            throw $exception;
        }
    }

    /**
     * Update Company Status or Credit Limit
     */
    public function updateCompany(Request $request, $id)
    {
        $request->validate([
            'status' => 'nullable|in:active,suspended',
            'billing_type' => 'nullable|in:prepaid,postpaid',
            'credit_limit' => 'nullable|numeric|min:0',
        ]);

        $company = Company::withTrashed()->findOrFail($id);
        $before = $company->only(['status', 'billing_type', 'credit_limit']);

        if ($request->has('status')) {
            $company->status = $request->status;
        }
        if ($request->has('billing_type')) {
            $company->billing_type = $request->billing_type;
        }
        if ($request->has('credit_limit')) {
            $company->credit_limit = $request->credit_limit;
        }

        $company->save();
        AuditService::record(
            $request,
            'company.updated',
            'company',
            $company->id,
            ['before' => $before, 'after' => $company->only(['status', 'billing_type', 'credit_limit'])]
        );

        return response()->json(['success' => true, 'message' => 'تم تحديث بيانات الشركة بنجاح']);
    }

    /**
     * تحديث أسعار الوقود الخاصة بالشركة.
     *
     * PUT /super-admin/companies/{id}/fuel-prices
     * Body: { "prices": [ { "fuel_type_id": 1, "price_per_liter": 14.50 }, ... ] }
     */
    public function updateFuelPrices(Request $request, $id)
    {
        $request->validate([
            'prices'                        => 'required|array|min:1',
            'prices.*.fuel_type_id'         => 'required|integer|exists:fuel_types,id',
            'prices.*.price_per_liter'      => 'required|numeric|min:0.01',
        ]);

        $company = Company::findOrFail($id);

        foreach ($request->prices as $p) {
            CompanyFuelPrice::updateOrCreate(
                [
                    'company_id'   => $company->id,
                    'fuel_type_id' => (int) $p['fuel_type_id'],
                ],
                ['price_per_liter' => (float) $p['price_per_liter']]
            );
        }

        AuditService::record(
            $request,
            'company.fuel_prices_updated',
            'company',
            $company->id,
            ['prices' => $request->prices]
        );

        $updated = CompanyFuelPrice::with('fuelType')
            ->where('company_id', $company->id)
            ->get()
            ->map(fn ($fp) => [
                'fuel_type_id'   => $fp->fuel_type_id,
                'fuel_type_name' => $fp->fuelType?->name,
                'price_per_liter'=> (float) $fp->price_per_liter,
            ]);

        // ---- إشعارات ----
        $updaterName = $request->user()->full_name ?? $request->user()->username ?? 'مدير النظام';
        $pricesPayload = collect($updated)->map(fn ($p) => [
            'fuel_name' => $p['fuel_type_name'],
            'new_price'  => $p['price_per_liter'],
        ])->all();
        NotificationService::notifyFuelPriceUpdated($company, $pricesPayload, $updaterName);

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث أسعار الوقود الخاصة بالشركة بنجاح',
            'prices'  => $updated,
        ]);
    }

    public function vehicles()
    {
        $vehicles = Vehicle::with(['company', 'fuelType', 'nfcTag', 'whitelistedDrivers:id,name,company_id'])
            ->whereHas('company')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Vehicle $vehicle): array => [
                'id'                   => $vehicle->id,
                'company_id'           => $vehicle->company_id,
                'company_name'         => $vehicle->company?->name,
                'plate_number'         => $vehicle->plate_number,
                'model'                => $vehicle->model,
                'fuel_type_id'         => $vehicle->fuel_type_id,
                'fuel_type_name'       => $vehicle->fuelType?->name,
                'max_liters_per_tx'    => $vehicle->max_liters_per_tx,
                'daily_limit_liters'   => $vehicle->daily_limit_liters,
                'monthly_limit_liters' => $vehicle->monthly_limit_liters,
                'status'               => $vehicle->status,
                'tag_uid'              => $vehicle->nfcTag?->tag_uid,
                'nfc_status'           => $vehicle->nfcTag?->status,
                'qr_payload'           => $vehicle->qrPayload(),
                'whitelisted_driver_ids' => $vehicle->whitelistedDrivers->pluck('id')->map(fn ($id) => (int) $id)->values()->toArray(),
                'whitelisted_driver_names' => $vehicle->whitelistedDrivers->pluck('name')->implode('، '),
            ]);

        return response()->json(['success' => true, 'data' => $vehicles]);
    }

    public function storeVehicle(Request $request)
    {
        $request->merge([
            'plate_number' => trim((string) $request->input('plate_number')),
        ]);
        $companyId = (int) $request->input('company_id');
        $validated = $request->validate([
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')->whereNull('deleted_at')],
            'plate_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('vehicles', 'plate_number')->where('company_id', $companyId),
            ],
            'model' => 'required|string|max:100',
            'fuel_type_id' => 'required|integer|exists:fuel_types,id',
            'max_liters_per_tx' => 'nullable|numeric|min:0.5',
            'daily_limit_liters' => 'nullable|numeric|min:0',
            'monthly_limit_liters' => 'nullable|numeric|min:0',
        ]);

        return DB::transaction(function () use ($request, $validated) {
            $vehicle = Vehicle::create([
                'company_id' => $validated['company_id'],
                'plate_number' => $validated['plate_number'],
                'model' => $validated['model'],
                'fuel_type_id' => $validated['fuel_type_id'],
                'max_liters_per_tx' => $validated['max_liters_per_tx'] ?? 80,
                'daily_limit_liters' => $validated['daily_limit_liters'] ?? 150,
                'monthly_limit_liters' => $validated['monthly_limit_liters'] ?? 2000,
                'status' => $validated['status'] ?? 'active',
            ]);

            AuditService::record(
                $request,
                'vehicle.created',
                'vehicle',
                $vehicle->id,
                [
                    'company_id' => $vehicle->company_id,
                    'plate_number' => $vehicle->plate_number,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'تم إضافة المركبة بنجاح',
                'vehicleId' => $vehicle->id,
            ], 201);
        });
    }

    public function updateVehicle(Request $request, $id)
    {
        $vehicle = Vehicle::findOrFail($id);
        $validated = $request->validate([
            'plate_number' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('vehicles', 'plate_number')
                    ->where('company_id', $vehicle->company_id)
                    ->ignore($vehicle->id),
            ],
            'model' => 'sometimes|required|string|max:100',
            'fuel_type_id' => 'sometimes|required|integer|exists:fuel_types,id',
            'max_liters_per_tx' => 'nullable|numeric|min:0.5',
            'daily_limit_liters' => 'nullable|numeric|min:0',
            'monthly_limit_liters' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,suspended',
        ]);
        $before = $vehicle->only([
            'plate_number', 'model', 'fuel_type_id', 'max_liters_per_tx',
            'daily_limit_liters', 'monthly_limit_liters', 'status',
        ]);

        $vehicle->fill($validated);
        $vehicle->save();

        AuditService::record(
            $request,
            'vehicle.updated',
            'vehicle',
            $vehicle->id,
            [
                'before' => $before,
                'after' => $vehicle->only([
                    'plate_number', 'model', 'fuel_type_id', 'max_liters_per_tx',
                    'daily_limit_liters', 'monthly_limit_liters', 'status',
                ]),
            ]
        );

        return response()->json(['success' => true, 'message' => 'تم تحديث بيانات المركبة بنجاح']);
    }

    public function drivers()
    {
        $drivers = Driver::with(['company', 'whitelistedVehicles:id,plate_number,model,company_id'])
            ->whereHas('company')
            ->withCount('transactions as total_trips')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Driver $driver): array => [
                'id' => $driver->id,
                'company_id' => $driver->company_id,
                'company_name' => $driver->company?->name,
                'name' => $driver->name,
                'phone' => $driver->phone,
                'national_id' => $driver->national_id,
                'is_locked' => $driver->locked_until && $driver->locked_until->isFuture(),
                'whitelisted_vehicle_ids' => $driver->whitelistedVehicles->pluck('id')->map(fn ($id) => (int) $id)->values()->toArray(),
                'whitelisted_vehicle_names' => $driver->whitelistedVehicles->pluck('plate_number')->implode('، '),
                'total_trips' => $driver->total_trips,
                'status' => $driver->status,
            ]);

        return response()->json(['success' => true, 'data' => $drivers]);
    }

    public function storeDriver(Request $request)
    {
        $companyId = (int) $request->input('company_id');
        $validated = $request->validate([
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')->whereNull('deleted_at')],
            'name' => 'required|string|max:150',
            'phone' => 'nullable|string|max:50',
            'national_id' => 'nullable|string|max:50',
            'pin' => ['required', 'regex:/^\d{4,6}$/'],
            'whitelisted_vehicle_ids' => ['nullable', 'array'],
            'whitelisted_vehicle_ids.*' => ['integer', Rule::exists('vehicles', 'id')->where('company_id', $companyId)],
        ]);

        return DB::transaction(function () use ($request, $validated) {
            $driver = Driver::create([
                'company_id' => $validated['company_id'],
                'name' => trim($validated['name']),
                'phone' => $validated['phone'] ?? null,
                'national_id' => $validated['national_id'] ?? null,
                'pin_hash' => Hash::make((string) $validated['pin']),
                'status' => 'active',
            ]);

            $vehicleIds = array_values(array_unique(array_map('intval', $validated['whitelisted_vehicle_ids'] ?? [])));
            if (!empty($vehicleIds)) {
                $driver->whitelistedVehicles()->sync($vehicleIds);
            }

            AuditService::record(
                $request,
                'driver.created',
                'driver',
                $driver->id,
                [
                    'company_id' => $driver->company_id,
                    'whitelisted_vehicle_ids' => $vehicleIds,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'تم إضافة السائق وتشفير كود PIN',
                'driverId' => $driver->id,
            ], 201);
        });
    }

    public function updateDriver(Request $request, $id)
    {
        $driver = Driver::findOrFail($id);
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:150',
            'phone' => 'nullable|string|max:50',
            'national_id' => 'nullable|string|max:50',
            'status' => 'nullable|in:active,suspended',
            'pin' => ['nullable', 'regex:/^\d{4,6}$/'],
            'whitelisted_vehicle_ids' => ['nullable', 'array'],
            'whitelisted_vehicle_ids.*' => ['integer', Rule::exists('vehicles', 'id')->where('company_id', (int) $driver->company_id)],
        ]);
        $before = $driver->only(['name', 'phone', 'national_id', 'status']);
        $beforeVehicles = $driver->whitelistedVehicles()->pluck('vehicles.id')->map(fn ($v) => (int) $v)->values()->toArray();

        $afterVehicles = $beforeVehicles;
        DB::transaction(function () use ($request, $driver, $validated, &$afterVehicles) {
            $driver->fill($request->only(['name', 'phone', 'national_id', 'status']));
            if (!empty($validated['pin'])) {
                $driver->pin_hash = Hash::make((string) $validated['pin']);
                $driver->failed_attempts = 0;
                $driver->locked_until = null;
            }
            $driver->save();

            if ($request->has('whitelisted_vehicle_ids')) {
                $afterVehicles = array_values(array_unique(array_map('intval', $validated['whitelisted_vehicle_ids'] ?? [])));
                $driver->whitelistedVehicles()->sync($afterVehicles);
            }
        });

        AuditService::record(
            $request,
            'driver.updated',
            'driver',
            $driver->id,
            [
                'before' => [...$before, 'whitelisted_vehicle_ids' => $beforeVehicles],
                'after' => [...$driver->only(['name', 'phone', 'national_id', 'status']), 'whitelisted_vehicle_ids' => $afterVehicles],
                'pin_reset' => !empty($validated['pin']),
            ]
        );

        return response()->json(['success' => true, 'message' => 'تم تحديث بيانات السائق بنجاح']);
    }

    /**
     * Top-up Balance (Deposit)
     */
    public function deposit(Request $request, $id)
    {
        $request->validate([
            'amount'      => 'required|numeric|min:1',
            'description' => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $company    = Company::where('id', $id)->lockForUpdate()->firstOrFail();
            $newBalance = round($company->balance + $request->amount, 2);

            $company->balance = $newBalance;
            $company->save();

            LedgerEntry::create([
                'company_id'   => $company->id,
                'entry_type'   => 'credit',
                'amount'       => $request->amount,
                'balance_after'=> $newBalance,
                'description'  => $request->description ?? 'إيداع نقدي / تحويل بنكي لتغذية الرصيد',
                'created_by'   => $request->user()->id,
            ]);

            AuditService::record(
                $request,
                'company.balance_deposit',
                'company',
                $company->id,
                ['amount' => (float) $request->amount, 'balance_after' => $newBalance]
            );

            // ---- إشعارات ----
            $depositorName = $request->user()->full_name ?? $request->user()->username ?? 'مدير النظام';
            NotificationService::notifyDepositReceived($company, (float) $request->amount, $newBalance, $depositorName);

            return response()->json([
                'success'    => true,
                'message'    => "تم إضافة مبلغ {$request->amount} ج.م للرصيد بنجاح",
                'newBalance' => $newBalance,
            ]);
        });
    }

    /**
     * List all Stations
     */
    public function stations()
    {
        $stations = Station::withCount('attendants')
            ->withCount('transactions')
            ->withSum('transactions as total_station_sales', 'total_amount')
            ->get();

        return response()->json(['success' => true, 'data' => $stations]);
    }

    /**
     * Store New Station
     */
    public function storeStation(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:150',
            'code' => 'required|string|unique:stations,code',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'geofence_radius_meters' => 'nullable|integer',
        ]);

        $station = Station::create([
            'name' => $request->name,
            'code' => $request->code,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'geofence_radius_meters' => $request->geofence_radius_meters ?? 200,
            'city' => $request->city ?? 'القاهرة',
            'address' => $request->address,
            'status' => 'active',
        ]);

        AuditService::record(
            $request,
            'station.created',
            'station',
            $station->id,
            ['code' => $station->code]
        );

        return response()->json(['success' => true, 'message' => 'تم إضافة المحطة بنجاح', 'stationId' => $station->id]);
    }

    public function updateStation(Request $request, $id)
    {
        $request->validate([
            'name' => 'nullable|string|max:150',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'geofence_radius_meters' => 'nullable|integer|min:1|max:100000',
            'city' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:255',
            'status' => 'nullable|in:active,inactive,suspended',
        ]);

        $station = Station::findOrFail($id);
        $before = $station->only([
            'name', 'latitude', 'longitude', 'geofence_radius_meters',
            'city', 'address', 'status',
        ]);
        $station->fill($request->only([
            'name', 'latitude', 'longitude', 'geofence_radius_meters',
            'city', 'address', 'status',
        ]));
        $station->save();

        AuditService::record(
            $request,
            'station.updated',
            'station',
            $station->id,
            [
                'before' => $before,
                'after' => $station->only([
                    'name', 'latitude', 'longitude', 'geofence_radius_meters',
                    'city', 'address', 'status',
                ]),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث بيانات المحطة بنجاح',
        ]);
    }

    /**
     * Store Attendant Account
     */
    public function storeAttendant(Request $request)
    {
        $request->validate([
            'station_id' => 'required|exists:stations,id',
            'username' => 'required|string',
            'password' => 'required|string|min:6',
            'full_name' => 'required|string',
        ]);

        if ($conflict = $this->usernameConflictResponse(trim((string) $request->username))) {
            return $conflict;
        }

        $attendant = User::createWithCredentials([
            'role' => 'attendant',
            'station_id' => $request->station_id,
            'username' => trim($request->username),
            'password_hash' => Hash::make($request->password),
            'full_name' => $request->full_name,
            'phone' => $request->phone,
            'status' => 'active',
        ]);

        AuditService::record(
            $request,
            'attendant.created',
            'user',
            $attendant->id,
            ['station_id' => $attendant->station_id]
        );

        return response()->json(['success' => true, 'message' => 'تم إنشاء حساب عامل المحطة بنجاح', 'attendantId' => $attendant->id]);
    }

    public function stationDevices(Request $request, $id)
    {
        $station = Station::findOrFail($id);
        $devices = PosDevice::where('station_id', $station->id)
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['success' => true, 'data' => $devices]);
    }

    public function storeStationDevice(Request $request, $id)
    {
        $station = Station::findOrFail($id);
        $request->validate([
            'device_code' => 'required|string|max:100|unique:pos_devices,device_code',
            'name' => 'required|string|max:150',
            'device_type' => 'nullable|string|max:50',
        ]);

        $device = PosDevice::create([
            'station_id' => $station->id,
            'device_code' => trim($request->device_code),
            'name' => trim($request->name),
            'device_type' => $request->device_type ?? 'POS',
            'status' => 'active',
            'created_at' => now(),
        ]);

        AuditService::record(
            $request,
            'pos_device.created',
            'pos_device',
            $device->id,
            ['station_id' => $station->id, 'device_code' => $device->device_code]
        );

        return response()->json(['success' => true, 'message' => 'تم اعتماد جهاز POS بنجاح', 'data' => $device]);
    }

    public function updateStationDevice(Request $request, $stationId, $deviceId)
    {
        $request->validate([
            'name' => 'nullable|string|max:150',
            'device_type' => 'nullable|string|max:50',
            'status' => 'nullable|in:active,inactive,suspended',
        ]);

        $device = PosDevice::where('id', $deviceId)
            ->where('station_id', $stationId)
            ->firstOrFail();
        $before = $device->only(['name', 'device_type', 'status']);
        $device->fill($request->only(['name', 'device_type', 'status']));
        $device->save();

        AuditService::record(
            $request,
            'pos_device.updated',
            'pos_device',
            $device->id,
            ['before' => $before, 'after' => $device->only(['name', 'device_type', 'status'])]
        );

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث جهاز POS بنجاح',
        ]);
    }

    public function storeDevice(Request $request)
    {
        $validated = $request->validate([
            'station_id' => 'required|integer|exists:stations,id',
            'device_code' => 'required|string|max:100|unique:pos_devices,device_code',
            'name' => 'required|string|max:150',
            'device_type' => 'nullable|string|max:50',
        ]);

        $device = PosDevice::create([
            'station_id' => $validated['station_id'],
            'device_code' => trim($validated['device_code']),
            'name' => trim($validated['name']),
            'device_type' => $validated['device_type'] ?? 'POS',
            'status' => 'active',
            'created_at' => now(),
        ]);

        AuditService::record(
            $request,
            'pos_device.created',
            'pos_device',
            $device->id,
            ['station_id' => $device->station_id, 'device_code' => $device->device_code]
        );

        return response()->json([
            'success' => true,
            'message' => 'تم اعتماد جهاز POS بنجاح',
            'deviceId' => $device->id,
        ], 201);
    }

    public function updateDevice(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:150',
            'device_type' => 'nullable|string|max:50',
            'status' => 'nullable|in:active,inactive,suspended',
        ]);

        $device = PosDevice::findOrFail($id);
        $before = $device->only(['name', 'device_type', 'status']);
        $device->fill($validated);
        $device->save();

        AuditService::record(
            $request,
            'pos_device.updated',
            'pos_device',
            $device->id,
            ['before' => $before, 'after' => $device->only(['name', 'device_type', 'status'])]
        );

        return response()->json(['success' => true, 'message' => 'تم تحديث جهاز POS بنجاح']);
    }

    public function users(Request $request)
    {
        $query = User::with(['company', 'station', 'roles', 'permissions'])
            ->where(function ($query) {
                $query->whereNull('company_id')
                    ->orWhereHas('company');
            })
            ->orderBy('id');

        if ($request->filled('role')) {
            if ($request->role === 'custom') {
                $query->whereNull('role');
            } else {
                $query->where('role', $request->role);
            }
        }
        if ($request->filled('company_id')) {
            $query->where('company_id', (int) $request->company_id);
        }
        if ($request->filled('station_id')) {
            $query->where('station_id', (int) $request->station_id);
        }
        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%");
            });
        }

        $paginated = $query->paginate(25);
        $paginated->getCollection()->transform(function (User $user) {
            $arr = $user->toArray();
            $arr['direct_permissions'] = $user->permissions->pluck('name')->values()->all();
            $arr['role_display'] = $user->role ?: ('صلاحيات مخصصة ('.count($arr['direct_permissions']).')');
            return $arr;
        });

        return response()->json(['success' => true, 'data' => $paginated]);
    }

    public function permissions()
    {
        $moduleDefinitions = [
            ['key' => 'dashboard',    'label' => 'لوحة المؤشرات',           'icon' => 'layout-dashboard'],
            ['key' => 'companies',    'label' => 'الشركات',                 'icon' => 'building-2'],
            ['key' => 'stations',     'label' => 'المحطات والأجهزة',        'icon' => 'fuel'],
            ['key' => 'users',        'label' => 'المستخدمون',              'icon' => 'users'],
            ['key' => 'workers',      'label' => 'العمال',                  'icon' => 'hard-hat'],
            ['key' => 'shifts',       'label' => 'الشيفتات',                'icon' => 'clock'],
            ['key' => 'vehicles',     'label' => 'المركبات',                'icon' => 'car-front'],
            ['key' => 'drivers',      'label' => 'السائقون',                'icon' => 'id-card'],
            ['key' => 'fuel_types',   'label' => 'الوقود والأسعار',         'icon' => 'droplet'],
            ['key' => 'transactions', 'label' => 'سجل التفويلات',           'icon' => 'receipt-text'],
            ['key' => 'audit_logs',   'label' => 'سجل التدقيق',             'icon' => 'clipboard-list'],
            ['key' => 'reports',      'label' => 'التقارير وكشوف الحسابات', 'icon' => 'bar-chart-3'],
            ['key' => 'settings',     'label' => 'الإعدادات',               'icon' => 'settings'],
        ];

        $actionLabels = [
            'view'   => 'عرض',
            'create' => 'إضافة',
            'edit'   => 'تعديل',
            'delete' => 'حذف',
        ];

        $existing = \Spatie\Permission\Models\Permission::pluck('name')->all();
        $existingSet = array_flip($existing);

        $modules = [];
        $flat = [];
        foreach ($moduleDefinitions as $mod) {
            $actions = [];
            foreach ($actionLabels as $action => $label) {
                $name = "{$mod['key']}.{$action}";
                if (isset($existingSet[$name])) {
                    $actions[] = [
                        'name'   => $name,
                        'action' => $action,
                        'label'  => $label,
                    ];
                    $flat[] = [
                        'name'  => $name,
                        'label' => "{$mod['label']} — {$label}",
                    ];
                }
            }
            if ($actions !== []) {
                $modules[] = [
                    'key'     => $mod['key'],
                    'label'   => $mod['label'],
                    'icon'    => $mod['icon'],
                    'actions' => $actions,
                ];
            }
        }

        $roles = \Spatie\Permission\Models\Role::with('permissions')
            ->get()
            ->mapWithKeys(fn ($r) => [
                $r->name => $r->permissions->pluck('name')->values()->all(),
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'modules'          => $modules,
                'actions'          => $actionLabels,
                'permissions'      => $flat,
                'role_permissions' => $roles,
            ],
        ]);
    }

    public function showUser($id)
    {
        $user = User::with(['company', 'station', 'roles', 'permissions'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => array_merge($user->toArray(), [
                'direct_permissions' => $user->permissions->pluck('name')->values()->all(),
                'roles' => $user->roles->pluck('name')->values()->all(),
            ]),
        ]);
    }

    public function workers(Request $request)
    {
        $query = User::with('station')
            ->whereIn('role', ['attendant', 'worker'])
            ->when($request->filled('station_id'), fn ($query) => $query->where('station_id', (int) $request->station_id))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->search);
                $query->where(function ($query) use ($search) {
                    $query->where('username', 'like', "%{$search}%")
                        ->orWhere('full_name', 'like', "%{$search}%");
                });
            })
            ->orderBy('full_name')
            ->get()
            ->map(fn (User $worker) => [
                'id' => $worker->id,
                'full_name' => $worker->full_name,
                'username' => $worker->username,
                'phone' => $worker->phone,
                'role' => $worker->role,
                'station_id' => $worker->station_id,
                'station_name' => $worker->station?->name,
                'status' => $worker->status,
            ]);

        return response()->json(['success' => true, 'data' => $query]);
    }

    public function storeWorker(Request $request)
    {
        $request->merge([
            'username' => trim((string) $request->input('username')),
        ]);

        $validated = $request->validate([
            'full_name' => 'required|string|max:150',
            'username' => 'required|string|max:100',
            'password' => 'required|string|min:8|max:255',
            'role' => 'required|in:attendant,worker',
            'station_id' => 'required|integer|exists:stations,id',
            'phone' => 'nullable|string|max:50',
            'status' => 'nullable|in:active,suspended',
        ]);

        if ($conflict = $this->usernameConflictResponse($validated['username'])) {
            return $conflict;
        }

        return DB::transaction(function () use ($request, $validated) {
            $worker = User::createWithCredentials([
                'role' => $validated['role'],
                'station_id' => $validated['station_id'],
                'username' => $validated['username'],
                'password_hash' => Hash::make($validated['password']),
                'full_name' => trim($validated['full_name']),
                'phone' => $validated['phone'] ?? null,
                'status' => $validated['status'] ?? 'active',
            ]);

            AuditService::record($request, 'worker.created', 'user', $worker->id, [
                'role' => $worker->role,
                'station_id' => $worker->station_id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'تم إضافة العامل بنجاح',
                'workerId' => $worker->id,
            ], 201);
        });
    }

    public function updateWorker(Request $request, $id)
    {
        $worker = User::whereIn('role', ['attendant', 'worker'])->findOrFail($id);
        if ($request->exists('username')) {
            $request->merge(['username' => trim((string) $request->input('username'))]);
        }

        $validated = $request->validate([
            'full_name' => 'sometimes|required|string|max:150',
            'username' => [
                'sometimes',
                'required',
                'string',
                'max:100',
            ],
            'password' => 'sometimes|nullable|string|min:8|max:255',
            'role' => 'sometimes|required|in:attendant,worker',
            'station_id' => 'sometimes|required|integer|exists:stations,id',
            'phone' => 'sometimes|nullable|string|max:50',
            'status' => 'sometimes|required|in:active,suspended',
        ]);

        if (isset($validated['username']) && ($conflict = $this->usernameConflictResponse($validated['username'], $worker->id))) {
            return $conflict;
        }

        $before = $worker->only(['full_name', 'username', 'phone', 'role', 'station_id', 'status']);
        $passwordChanged = filled($validated['password'] ?? null);
        $accessChanged = collect(['role', 'station_id', 'status'])
            ->contains(fn (string $field) => array_key_exists($field, $validated) && $validated[$field] != $worker->{$field});

        DB::transaction(function () use ($request, $worker, $validated, $before, $passwordChanged, $accessChanged) {
            $worker->fill(collect($validated)->except('password')->all());

            if ($passwordChanged) {
                $worker->password_hash = Hash::make($validated['password']);
                $worker->password_changed_at = now();
            }

            $worker->syncLegacyAuthenticationColumns();
            $worker->save();
            $worker->syncRoles([$worker->role]);

            if ($passwordChanged || $accessChanged) {
                $worker->tokens()->delete();
            }

            AuditService::record($request, 'worker.updated', 'user', $worker->id, [
                'before' => $before,
                'after' => $worker->only(['full_name', 'username', 'phone', 'role', 'station_id', 'status']),
            ]);
        });

        return response()->json(['success' => true, 'message' => 'تم تحديث بيانات العامل بنجاح']);
    }

    public function destroyWorker(Request $request, $id)
    {
        $worker = User::whereIn('role', ['attendant', 'worker'])->findOrFail($id);

        if ($request->user()->is($worker)) {
            return response()->json(['success' => false, 'message' => 'لا يمكن حذف حسابك أثناء تسجيل الدخول'], 409);
        }

        if (FuelTransaction::where('attendant_id', $worker->id)->exists()
            || WorkerShift::where('worker_id', $worker->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'للعامل سجل شيفت أو عمليات؛ غيّر حالة الحساب إلى موقوف للحفاظ على السجلات',
            ], 409);
        }

        DB::transaction(function () use ($request, $worker) {
            AuditService::record($request, 'worker.deleted', 'user', $worker->id, [
                'username' => $worker->username,
                'station_id' => $worker->station_id,
            ]);
            $worker->tokens()->delete();
            $worker->syncRoles([]);
            $worker->forceDelete();
        });

        return response()->json(['success' => true, 'message' => 'تم حذف العامل بنجاح']);
    }

    public function storeUser(Request $request)
    {
        $request->merge([
            'username' => trim((string) $request->input('username')),
            'role' => trim((string) $request->input('role', '')) !== '' ? trim((string) $request->input('role')) : null,
        ]);

        $role = $request->input('role');
        $scopeRules = $role !== null
            ? $this->userScopeRules((string) $role)
            : [
                'company_id' => ['nullable', 'integer', Rule::exists('companies', 'id')->whereNull('deleted_at')],
                'station_id' => 'nullable|integer|exists:stations,id',
            ];

        $validated = $request->validate([
            'role' => 'nullable|in:super_admin,company_admin,station_admin,attendant,worker',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|exists:permissions,name',
            'username' => 'required|string|max:100',
            'password' => 'required|string|min:6|max:255',
            'full_name' => 'required|string|max:150',
            'phone' => 'nullable|string|max:50',
            'status' => 'nullable|in:active,suspended',
            ...$scopeRules,
        ]);

        $directPermissions = array_values(array_unique($validated['permissions'] ?? []));
        if ($role === null && $directPermissions === []) {
            return response()->json([
                'success' => false,
                'message' => 'يجب اختيار دور للمستخدم أو تحديد صلاحية واحدة على الأقل.',
            ], 422);
        }

        if ($conflict = $this->usernameConflictResponse($validated['username'])) {
            return $conflict;
        }

        return DB::transaction(function () use ($request, $validated, $role, $directPermissions) {
            $user = User::createWithCredentials([
                'role' => $role,
                'company_id' => $validated['company_id'] ?? null,
                'station_id' => $validated['station_id'] ?? null,
                'username' => $validated['username'],
                'password_hash' => Hash::make($validated['password']),
                'full_name' => $validated['full_name'],
                'phone' => $validated['phone'] ?? null,
                'status' => $validated['status'] ?? 'active',
            ]);

            if ($role === null) {
                $user->syncRoles([]);
                $user->syncPermissions($this->expandLegacyPermissions($directPermissions));
            } elseif ($directPermissions !== []) {
                $user->syncPermissions($this->expandLegacyPermissions($directPermissions));
            }

            AuditService::record(
                $request,
                'user.created',
                'user',
                $user->id,
                [
                    'role' => $user->role,
                    'direct_permissions' => $directPermissions,
                    'company_id' => $user->company_id,
                    'station_id' => $user->station_id,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'تم إنشاء المستخدم بنجاح',
                'userId' => $user->id,
            ], 201);
        });
    }

    public function updateUser(Request $request, $id)
    {
        $user = User::findOrFail($id);
        if ($request->exists('username')) {
            $request->merge([
                'username' => trim((string) $request->input('username')),
            ]);
        }

        $roleSubmitted = $request->exists('role');
        if ($roleSubmitted) {
            $rawRole = trim((string) $request->input('role', ''));
            $request->merge(['role' => $rawRole !== '' ? $rawRole : null]);
        }
        $role = $roleSubmitted ? $request->input('role') : $user->role;
        $permissionsSubmitted = $request->exists('permissions');

        $rules = [
            'status' => 'nullable|in:active,suspended',
            'full_name' => 'nullable|string|max:150',
            'phone' => 'nullable|string|max:50',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|exists:permissions,name',
            'username' => [
                'sometimes',
                'required',
                'string',
                'max:100',
            ],
            'password' => 'sometimes|nullable|string|min:6|max:255',
        ];

        if ($roleSubmitted) {
            $rules['role'] = 'nullable|in:super_admin,company_admin,station_admin,attendant,worker';
            $scopeRules = $role !== null
                ? $this->userScopeRules((string) $role)
                : [
                    'company_id' => ['nullable', 'integer', Rule::exists('companies', 'id')->whereNull('deleted_at')],
                    'station_id' => 'nullable|integer|exists:stations,id',
                ];
            $rules = array_merge($rules, $scopeRules);
        } else {
            $rules['company_id'] = 'prohibited';
            $rules['station_id'] = 'prohibited';
        }

        $validated = $request->validate($rules);

        $directPermissions = $permissionsSubmitted
            ? array_values(array_unique($validated['permissions'] ?? []))
            : $user->permissions()->pluck('name')->all();

        if ($role === null && $directPermissions === []) {
            return response()->json([
                'success' => false,
                'message' => 'يجب اختيار دور للمستخدم أو تحديد صلاحية واحدة على الأقل.',
            ], 422);
        }

        if (isset($validated['username']) && ($conflict = $this->usernameConflictResponse($validated['username'], $user->id))) {
            return $conflict;
        }
        $before = $user->only(['username', 'full_name', 'phone', 'status', 'role', 'company_id', 'station_id']);
        $passwordChanged = !empty($validated['password']);

        DB::transaction(function () use ($request, $user, $validated, $roleSubmitted, $role, $permissionsSubmitted, $directPermissions, $before, $passwordChanged) {
            $user->fill($request->only(['username', 'full_name', 'phone', 'status']));

            if ($roleSubmitted) {
                $user->role = $role;
                $user->company_id = $validated['company_id'] ?? null;
                $user->station_id = $validated['station_id'] ?? null;
            }

            if ($passwordChanged) {
                $user->password_hash = Hash::make($validated['password']);
                $user->password_changed_at = now();
            }

            $user->syncLegacyAuthenticationColumns();
            $user->save();

            if ($roleSubmitted) {
                $user->syncRoles($role !== null ? [$role] : []);
            }

            if ($permissionsSubmitted) {
                $user->syncPermissions($this->expandLegacyPermissions($directPermissions));
            } elseif ($roleSubmitted && $role !== null) {
                $user->syncPermissions([]);
            }

            if ($passwordChanged) {
                $user->tokens()->delete();
            }

            AuditService::record(
                $request,
                'user.updated',
                'user',
                $user->id,
                [
                    'before' => $before,
                    'after' => $user->only(['username', 'full_name', 'phone', 'status', 'role', 'company_id', 'station_id']),
                    'direct_permissions' => $directPermissions,
                ]
            );
        });

        return response()->json(['success' => true, 'message' => 'تم تحديث المستخدم بنجاح']);
    }

    /**
     * Map new CRUD permissions to the legacy permissions still checked by
     * API middleware and older Android app builds.
     */
    private function expandLegacyPermissions(array $permissions): array
    {
        if ($permissions === []) {
            return [];
        }

        $map = [
            'dashboard.view'      => ['company.manage'],
            'companies.view'      => ['company.manage'],
            'companies.edit'      => ['company.manage'],
            'stations.view'       => ['station.manage'],
            'stations.create'     => ['station.manage'],
            'stations.edit'       => ['station.manage'],
            'shifts.view'         => ['worker.operate'],
            'shifts.create'       => ['worker.operate'],
            'shifts.edit'         => ['worker.operate'],
            'vehicles.view'       => ['vehicle.manage'],
            'vehicles.create'     => ['vehicle.manage'],
            'vehicles.edit'       => ['vehicle.manage'],
            'vehicles.delete'     => ['vehicle.manage'],
            'drivers.view'        => ['driver.manage'],
            'drivers.create'      => ['driver.manage'],
            'drivers.edit'        => ['driver.manage'],
            'drivers.delete'      => ['driver.manage'],
            'fuel_types.view'     => ['fuel.manage'],
            'fuel_types.edit'     => ['fuel.manage'],
            'transactions.view'   => ['transaction.view'],
            'transactions.create' => ['worker.operate'],
            'transactions.delete' => ['transaction.reverse'],
            'reports.view'        => ['report.view', 'ledger.view'],
            'audit_logs.view'     => ['audit.view'],
        ];

        $expanded = $permissions;
        foreach ($permissions as $perm) {
            if (isset($map[$perm])) {
                foreach ($map[$perm] as $legacy) {
                    $expanded[] = $legacy;
                }
            }
        }

        $expanded = array_values(array_unique($expanded));
        $existing = \Spatie\Permission\Models\Permission::whereIn('name', $expanded)->pluck('name')->all();

        return $existing;
    }

    public function archivedUsers()
    {
        $users = User::onlyTrashed()
            ->with(['company', 'station'])
            ->orderByDesc('deleted_at')
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'username' => $user->username,
                'full_name' => $user->full_name,
                'role' => $user->role,
                'status' => $user->status,
                'company_id' => $user->company_id,
                'station_id' => $user->station_id,
                'phone' => $user->phone,
                'archived_at' => $user->deleted_at,
            ]);

        return response()->json(['success' => true, 'data' => $users]);
    }

    public function archiveUser(Request $request, $id)
    {
        $user = User::findOrFail($id);

        if ($request->user()->is($user)) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن أرشفة حسابك أثناء تسجيل الدخول',
            ], 409);
        }

        if ($user->role === 'super_admin' && User::where('role', 'super_admin')->where('status', 'active')->count() <= 1) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن أرشفة آخر مدير نظام نشط',
            ], 409);
        }

        DB::transaction(function () use ($request, $user) {
            $user->tokens()->delete();
            $user->delete();

            AuditService::record($request, 'user.archived', 'user', $user->id, [
                'username' => $user->username,
                'role' => $user->role,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'تم حذف المستخدم إلى الأرشيف. يمكن استعادته لاحقاً',
        ]);
    }

    public function restoreUser(Request $request, $id)
    {
        $user = User::onlyTrashed()->findOrFail($id);
        $user->restore();

        AuditService::record($request, 'user.restored', 'user', $user->id, [
            'username' => $user->username,
            'role' => $user->role,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تمت استعادة المستخدم بنجاح',
        ]);
    }

    private function usernameConflictResponse(string $username, ?int $ignoreId = null)
    {
        $existing = User::withTrashed()
            ->where('username', $username)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->first();

        if (! $existing) {
            return null;
        }

        return response()->json([
            'success' => false,
            'message' => $existing->trashed()
                ? 'هذا المستخدم موجود في الأرشيف. افتح صفحة المستخدمين المؤرشفين ثم اضغط استعادة.'
                : 'اسم المستخدم مستخدم بالفعل. اختر اسماً آخر.',
        ], 422);
    }

    private function userScopeRules(string $role): array
    {
        return [
            'company_id' => $role === 'company_admin'
                ? ['required', 'integer', Rule::exists('companies', 'id')->whereNull('deleted_at')]
                : 'prohibited',
            'station_id' => in_array($role, ['station_admin', 'attendant', 'worker'], true)
                ? 'required|integer|exists:stations,id'
                : 'prohibited',
        ];
    }

    public function resetUserPassword(Request $request, $id)
    {
        $request->validate([
            'password' => 'required|string|min:8',
        ]);

        $user = User::findOrFail($id);
        $user->password_hash = Hash::make((string) $request->password);
        $user->password = $user->password_hash;
        $user->password_changed_at = now();
        $user->syncLegacyAuthenticationColumns();
        $user->save();
        $user->tokens()->delete();

        AuditService::record(
            $request,
            'user.password_reset',
            'user',
            $user->id,
            ['force_logout' => true]
        );

        return response()->json([
            'success' => true,
            'message' => 'تم إعادة تعيين كلمة المرور وإلغاء جلسات المستخدم',
        ]);
    }

    public function auditLogs(Request $request)
    {
        $query = AuditLog::with('user')->orderByDesc('created_at');

        if ($request->filled('entity_type')) {
            $query->where('entity_type', $request->entity_type);
        }
        if ($request->filled('action')) {
            $query->where('action', 'like', '%' . trim((string) $request->action) . '%');
        }

        return response()->json(['success' => true, 'data' => $query->paginate(50)]);
    }

    /**
     * Get Fuel Types & Price History
     */
    public function fuelTypes()
    {
        $fuels = FuelType::all();
        $history = FuelPriceHistory::with(['fuelType', 'user'])
            ->orderBy('effective_from', 'desc')
            ->limit(20)
            ->get()
            ->map(function ($h) {
                return [
                    'id' => $h->id,
                    'fuel_name' => $h->fuelType?->name,
                    'price_per_liter' => $h->price_per_liter,
                    'effective_from' => $h->effective_from,
                    'changed_by_name' => $h->user?->full_name ?? 'المدير التنفيذي',
                ];
            });

        return response()->json(['success' => true, 'data' => ['fuels' => $fuels, 'history' => $history]]);
    }

    public function storeFuelType(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:fuel_types,code',
            'name' => 'required|string|max:100',
            'price_per_liter' => 'required|numeric|min:0.5',
        ]);

        return DB::transaction(function () use ($request, $validated) {
            $fuelType = FuelType::create($validated);

            FuelPriceHistory::create([
                'fuel_type_id' => $fuelType->id,
                'price_per_liter' => $fuelType->price_per_liter,
                'effective_from' => now(),
                'changed_by_user_id' => $request->user()->id,
            ]);

            AuditService::record(
                $request,
                'fuel_type.created',
                'fuel_type',
                $fuelType->id,
                [
                    'code' => $fuelType->code,
                    'name' => $fuelType->name,
                    'price_per_liter' => (float) $fuelType->price_per_liter,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'تم إضافة نوع الوقود',
                'fuelTypeId' => $fuelType->id,
            ], 201);
        });
    }

    /**
     * Update Fuel Official Price
     */
    public function updateFuelPrice(Request $request, $id)
    {
        $request->validate(['price_per_liter' => 'required|numeric|min:0.5']);

        return DB::transaction(function () use ($request, $id) {
            $fuel = FuelType::findOrFail($id);
            $fuel->price_per_liter = $request->price_per_liter;
            $fuel->save();

            FuelPriceHistory::create([
                'fuel_type_id' => $fuel->id,
                'price_per_liter' => $request->price_per_liter,
                'effective_from' => now(),
                'changed_by_user_id' => $request->user()->id,
            ]);

            AuditService::record(
                $request,
                'fuel_price.updated',
                'fuel_type',
                $fuel->id,
                ['price_per_liter' => (float) $request->price_per_liter]
            );

            return response()->json(['success' => true, 'message' => 'تم تحديث سعر الوقود الرسمي وتسجيله في السجل التاريخي']);
        });
    }

    /**
     * List all Transactions across all Stations & Companies
     * GET /super-admin/transactions
     *
     * Filters: company_id, station_id, attendant_id, fuel_type_id,
     *          is_flagged, status, date_from, date_to, search, per_page
     */
    public function transactions(Request $request)
    {
        $request->validate([
            'company_id'   => 'nullable|integer',
            'station_id'   => 'nullable|integer',
            'attendant_id' => 'nullable|integer',
            'fuel_type_id' => 'nullable|integer',
            'is_flagged'   => 'nullable|boolean',
            'status'       => 'nullable|in:completed,reversed,pending',
            'date_from'    => 'nullable|date',
            'date_to'      => 'nullable|date|after_or_equal:date_from',
            'search'       => 'nullable|string|max:100',
            'per_page'     => 'nullable|integer|min:10|max:200',
        ]);

        $query = FuelTransaction::with(['company', 'station', 'attendant', 'vehicle', 'driver', 'fuelType'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('company_id'))   $query->where('company_id',   $request->company_id);
        if ($request->filled('station_id'))   $query->where('station_id',   $request->station_id);
        if ($request->filled('attendant_id')) $query->where('attendant_id', $request->attendant_id);
        if ($request->filled('fuel_type_id')) $query->where('fuel_type_id', $request->fuel_type_id);
        if ($request->filled('status'))       $query->where('status',       $request->status);
        if ($request->has('is_flagged'))      $query->where('is_flagged',   filter_var($request->is_flagged, FILTER_VALIDATE_BOOLEAN));

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $s = trim((string) $request->search);
            $query->where(function ($q) use ($s) {
                $q->where('transaction_code', 'like', "%{$s}%")
                  ->orWhereHas('vehicle',  fn ($v) => $v->where('plate_number', 'like', "%{$s}%"))
                  ->orWhereHas('driver',   fn ($d) => $d->where('name',         'like', "%{$s}%"))
                  ->orWhereHas('company',  fn ($c) => $c->where('name',         'like', "%{$s}%"))
                  ->orWhereHas('station',  fn ($st) => $st->where('name',       'like', "%{$s}%"))
                  ->orWhereHas('attendant',fn ($a) => $a->where('full_name',    'like', "%{$s}%"));
            });
        }

        $perPage = (int) ($request->per_page ?? 50);
        $paginated = $query->paginate($perPage);

        // إحصائيات مجموعة على الفلاتر الحالية (بدون pagination)
        $statsQuery = FuelTransaction::query();
        if ($request->filled('company_id'))   $statsQuery->where('company_id',   $request->company_id);
        if ($request->filled('station_id'))   $statsQuery->where('station_id',   $request->station_id);
        if ($request->filled('date_from'))    $statsQuery->whereDate('created_at', '>=', $request->date_from);
        if ($request->filled('date_to'))      $statsQuery->whereDate('created_at', '<=', $request->date_to);
        if ($request->filled('status'))       $statsQuery->where('status', $request->status);
        $stats = $statsQuery->where('status', 'completed')
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(liters),0) as total_liters, COALESCE(SUM(total_amount),0) as total_amount, SUM(CASE WHEN is_flagged=1 THEN 1 ELSE 0 END) as flagged_count')
            ->first();

        $data = $paginated->through(function ($tx) {
            return [
                'id'                         => $tx->id,
                'transaction_code'           => $tx->transaction_code,
                'status'                     => $tx->status,
                'created_at'                 => $tx->created_at?->toIso8601String(),
                'completed_at'               => $tx->completed_at,
                'company_id'                 => $tx->company_id,
                'company_name'               => $tx->company?->name,
                'station_id'                 => $tx->station_id,
                'station_name'               => $tx->station?->name,
                'attendant_id'               => $tx->attendant_id,
                'attendant_name'             => $tx->attendant?->full_name ?? $tx->attendant?->username,
                'vehicle_id'                 => $tx->vehicle_id,
                'plate_number'               => $tx->vehicle?->plate_number,
                'vehicle_model'              => $tx->vehicle?->model,
                'driver_id'                  => $tx->driver_id,
                'driver_name'                => $tx->driver?->name,
                'fuel_type_id'               => $tx->fuel_type_id,
                'fuel_type_name'             => $tx->fuelType?->name,
                'liters'                     => (float) $tx->liters,
                'unit_price'                 => (float) $tx->unit_price,
                'total_amount'               => (float) $tx->total_amount,
                'currency'                   => $tx->currency,
                'verification_method'        => $tx->verification_method,
                'odometer_image_url'         => $tx->odometerImageUrl(),
                'device_id'                  => $tx->device_id,
                'gps_lat'                    => $tx->gps_lat,
                'gps_lng'                    => $tx->gps_lng,
                'distance_to_station_meters' => (float) $tx->distance_to_station_meters,
                'is_flagged'                 => (bool) $tx->is_flagged,
                'flag_reason'                => $tx->flag_reason,
                'reversed_at'                => $tx->reversed_at,
                'reversal_reason'            => $tx->reversal_reason,
            ];
        });

        return response()->json([
            'success' => true,
            'stats'   => [
                'total_count'   => (int)   ($stats->total_count   ?? 0),
                'total_liters'  => (float) ($stats->total_liters  ?? 0),
                'total_amount'  => (float) ($stats->total_amount  ?? 0),
                'flagged_count' => (int)   ($stats->flagged_count ?? 0),
            ],
            'data'    => $data,
        ]);
    }

    public function reverseTransaction(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|max:255',
        ]);

        try {
            $result = TransactionService::reverse(
                $request,
                (int) $id,
                trim($request->reason)
            );
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'code' => 'REVERSAL_NOT_ALLOWED',
                'message' => $e->getMessage(),
            ], 409);
        }

        return response()->json([
            'success' => true,
            'is_replay' => $result['is_replay'],
            'message' => 'تم عكس المعاملة وإضافة قيد التعويض بنجاح',
            'balance_after' => $result['balance_after'] ?? $result['transaction']->company?->balance,
            'transaction_id' => $result['transaction']->id,
        ]);
    }

    public function reconciliation(Request $request)
    {
        $request->validate([
            'company_id' => 'required|exists:companies,id',
        ]);

        return response()->json([
            'success' => true,
            'data' => TransactionService::reconciliation((int) $request->company_id),
        ]);
    }

    // =========================================================================
    // Account Statement
    // =========================================================================

    /**
     * كشف حساب مفصّل بفلاتر للمدير العام
     * GET /super-admin/companies/{id}/statement?from=&to=&type=&fuel_type_id=&per_page=
     */
    public function companyStatement(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'from'         => 'nullable|date',
            'to'           => 'nullable|date|after_or_equal:from',
            'type'         => 'nullable|in:all,credit,debit',
            'fuel_type_id' => 'nullable|integer|exists:fuel_types,id',
            'per_page'     => 'nullable|integer|min:10|max:500',
        ]);

        $company  = Company::findOrFail($id);
        $from     = $request->filled('from') ? $request->input('from') : null;
        $to       = $request->filled('to')   ? $request->input('to')   : null;
        $type     = $request->input('type', 'all');
        $perPage  = (int) ($request->input('per_page', 50));

        return response()->json([
            'success' => true,
            'data'    => StatementService::build($company, $from, $to, $type, $request->input('fuel_type_id'), $perPage),
        ]);
    }

    // =========================================================================
    // Worker Shifts Management (Start / End / Listing)
    // =========================================================================

    public function shifts(Request $request)
    {
        $query = WorkerShift::with([
            'worker:id,full_name,username,station_id',
            'station:id,name,code',
            'device:id,device_code,name,station_id,status',
        ])->orderByDesc('started_at')->orderByDesc('id');

        if ($request->filled('status') && in_array($request->status, ['active', 'closed'], true)) {
            $query->where('status', $request->status);
        }
        if ($request->filled('station_id')) {
            $query->where('station_id', (int) $request->station_id);
        }
        if ($request->filled('worker_id')) {
            $query->where('worker_id', (int) $request->worker_id);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('started_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('started_at', '<=', $request->date_to);
        }
        if ($request->filled('search')) {
            $s = trim((string) $request->search);
            $query->where(function ($q) use ($s) {
                $q->whereHas('worker', fn ($w) => $w->where('full_name', 'like', "%{$s}%")->orWhere('username', 'like', "%{$s}%"))
                  ->orWhereHas('station', fn ($st) => $st->where('name', 'like', "%{$s}%"))
                  ->orWhereHas('device', fn ($d) => $d->where('device_code', 'like', "%{$s}%")->orWhere('name', 'like', "%{$s}%"));
            });
        }

        $perPage = min(max((int) ($request->per_page ?? 30), 10), 200);
        $paginated = $query->paginate($perPage);

        $statsQuery = WorkerShift::query();
        if ($request->filled('station_id')) {
            $statsQuery->where('station_id', (int) $request->station_id);
        }
        if ($request->filled('worker_id')) {
            $statsQuery->where('worker_id', (int) $request->worker_id);
        }
        if ($request->filled('date_from')) {
            $statsQuery->whereDate('started_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $statsQuery->whereDate('started_at', '<=', $request->date_to);
        }

        $stats = $statsQuery->selectRaw(
            "COUNT(*) as total_shifts,
             SUM(CASE WHEN status = 'active' AND ended_at IS NULL THEN 1 ELSE 0 END) as active_shifts,
             SUM(CASE WHEN status = 'closed' OR ended_at IS NOT NULL THEN 1 ELSE 0 END) as closed_shifts,
             COALESCE(SUM(opening_cash), 0) as total_opening_cash,
             COALESCE(SUM(closing_cash), 0) as total_closing_cash"
        )->first();

        $totalSales = 0.0;
        $totalMeterLiters = 0.0;
        $discrepancyCount = 0;

        $paginated->through(function (WorkerShift $shift) use (&$totalSales, &$totalMeterLiters, &$discrepancyCount) {
            $endBound = $shift->ended_at ?? now();
            $txSummary = FuelTransaction::where('station_id', $shift->station_id)
                ->where('attendant_id', $shift->worker_id)
                ->where('status', 'completed')
                ->where('created_at', '>=', $shift->started_at)
                ->where('created_at', '<=', $endBound)
                ->selectRaw('COUNT(*) as tx_count, COALESCE(SUM(liters), 0) as liters, COALESCE(SUM(total_amount), 0) as sales')
                ->first();

            $sales = (float) ($txSummary->sales ?? 0);
            $meterLiters = $shift->meterLiters();
            $totalSales += $sales;
            if ($meterLiters !== null && $meterLiters >= 0) {
                $totalMeterLiters += $meterLiters;
            }
            if ($shift->has_meter_discrepancy) {
                $discrepancyCount++;
            }

            return [
                'id'                      => $shift->id,
                'status'                  => ($shift->status === 'active' && !$shift->ended_at) ? 'active' : 'closed',
                'worker_id'               => $shift->worker_id,
                'worker_name'             => $shift->worker?->full_name ?: $shift->worker?->username ?: '—',
                'worker_username'         => $shift->worker?->username,
                'station_id'              => $shift->station_id,
                'station_name'            => $shift->station?->name ?? '—',
                'device_id'               => $shift->device_id,
                'device_code'             => $shift->device?->device_code,
                'device_name'             => $shift->device?->name,
                'started_at'              => $shift->started_at?->toIso8601String(),
                'ended_at'                => $shift->ended_at?->toIso8601String(),
                'duration_minutes'        => $shift->started_at ? (int) $shift->started_at->diffInMinutes($endBound) : 0,
                'opening_cash'            => (float) ($shift->opening_cash ?? 0),
                'closing_cash'            => $shift->closing_cash !== null ? (float) $shift->closing_cash : null,
                'opening_meter_reading'   => $shift->opening_meter_reading !== null ? (float) $shift->opening_meter_reading : null,
                'closing_meter_reading'   => $shift->closing_meter_reading !== null ? (float) $shift->closing_meter_reading : null,
                'opening_meter_image_url' => $shift->openingMeterImageUrl(),
                'closing_meter_image_url' => $shift->closingMeterImageUrl(),
                'meter_liters'            => $meterLiters,
                'previous_shift_id'       => $shift->previous_shift_id,
                'previous_closing_meter'  => $shift->previous_closing_meter !== null ? (float) $shift->previous_closing_meter : null,
                'meter_discrepancy'       => (float) ($shift->meter_discrepancy ?? 0),
                'has_meter_discrepancy'   => (bool) $shift->has_meter_discrepancy,
                'discrepancy_note'        => $shift->discrepancy_note,
                'tx_count'                => (int) ($txSummary->tx_count ?? 0),
                'liters'                  => (float) ($txSummary->liters ?? 0),
                'sales'                   => $sales,
            ];
        });

        return response()->json([
            'success' => true,
            'stats'   => [
                'total_shifts'       => (int) ($stats->total_shifts ?? 0),
                'active_shifts'      => (int) ($stats->active_shifts ?? 0),
                'closed_shifts'      => (int) ($stats->closed_shifts ?? 0),
                'total_opening_cash' => (float) ($stats->total_opening_cash ?? 0),
                'total_closing_cash' => (float) ($stats->total_closing_cash ?? 0),
                'page_sales'         => $totalSales,
                'page_meter_liters'  => round($totalMeterLiters, 2),
                'discrepancy_count'  => $discrepancyCount,
            ],
            'data'    => $paginated,
        ]);
    }

    public function startShift(Request $request)
    {
        $validated = $request->validate([
            'worker_id'             => 'required|integer|exists:users,id',
            'station_id'            => 'required|integer|exists:stations,id',
            'device_id'             => 'nullable|integer|exists:pos_devices,id',
            'opening_cash'          => 'nullable|numeric|min:0',
            'opening_meter_reading' => 'nullable|numeric|min:0',
            'opening_meter_image'   => 'nullable|image|max:20480',
        ]);

        $worker = User::findOrFail($validated['worker_id']);
        $station = Station::findOrFail($validated['station_id']);

        $existing = WorkerShift::where('worker_id', $worker->id)
            ->where('status', 'active')
            ->whereNull('ended_at')
            ->first();

        if ($existing) {
            return response()->json([
                'success' => false,
                'code'    => 'SHIFT_ALREADY_ACTIVE',
                'message' => 'هذا العامل لديه شيفت نشط بالفعل (#' . $existing->id . ')',
            ], 409);
        }

        $device = null;
        if (!empty($validated['device_id'])) {
            $device = PosDevice::where('id', $validated['device_id'])
                ->where('station_id', $station->id)
                ->first();
            if (!$device) {
                return response()->json([
                    'success' => false,
                    'message' => 'جهاز POS المختار غير مرتبط بهذه المحطة',
                ], 422);
            }
        }

        $openingReading = isset($validated['opening_meter_reading']) && $validated['opening_meter_reading'] !== ''
            ? round((float) $validated['opening_meter_reading'], 2)
            : null;

        $openingImagePath = $request->hasFile('opening_meter_image')
            ? $request->file('opening_meter_image')->store('shift_meters', 'public')
            : null;

        $prevQuery = WorkerShift::where('station_id', $station->id)
            ->where('status', 'closed')
            ->whereNotNull('closing_meter_reading');
        if ($device) {
            $prevQuery->where('device_id', $device->id);
        }
        $prevShift = $prevQuery->orderByDesc('ended_at')->orderByDesc('id')->first();

        $prevClosing = $prevShift ? round((float) $prevShift->closing_meter_reading, 2) : null;
        $discrepancy = 0.0;
        $hasDiscrepancy = false;
        $discrepancyNote = null;

        if ($openingReading !== null && $prevClosing !== null) {
            $discrepancy = round($openingReading - $prevClosing, 2);
            if (abs($discrepancy) > 0.009) {
                $hasDiscrepancy = true;
                $sign = $discrepancy > 0 ? '+' : '';
                $discrepancyNote = "فرق في قراءة العداد عن إغلاق الشيفت السابق (#{$prevShift->id}): السابق {$prevClosing}، البداية {$openingReading}، الفرق {$sign}{$discrepancy}";
            }
        }

        $shift = WorkerShift::create([
            'worker_id'              => $worker->id,
            'station_id'             => $station->id,
            'device_id'              => $device?->id,
            'previous_shift_id'      => $prevShift?->id,
            'previous_closing_meter' => $prevClosing,
            'meter_discrepancy'      => $discrepancy,
            'has_meter_discrepancy'  => $hasDiscrepancy,
            'discrepancy_note'       => $discrepancyNote,
            'started_at'             => now(),
            'opening_cash'           => $validated['opening_cash'] ?? 0,
            'opening_meter_reading'  => $openingReading,
            'opening_meter_image'    => $openingImagePath,
            'status'                 => 'active',
            'created_at'             => now(),
        ]);

        if ($device) {
            $device->last_seen_at = now();
            $device->save();
        }

        if ($hasDiscrepancy) {
            NotificationService::notifyShiftMeterDiscrepancy($shift, $prevClosing, $openingReading, $discrepancy);
        }

        AuditService::log($request, 'shift.started_by_admin', 'worker_shift', $shift->id, null, [
            'worker_id'             => $shift->worker_id,
            'station_id'            => $shift->station_id,
            'device_id'             => $shift->device_id,
            'opening_cash'          => (float) $shift->opening_cash,
            'opening_meter_reading' => $openingReading,
            'has_meter_discrepancy' => $hasDiscrepancy,
            'meter_discrepancy'     => $discrepancy,
        ]);

        return response()->json([
            'success'              => true,
            'message'              => $hasDiscrepancy
                ? 'تم بدء الشيفت — تنبيه: يوجد فرق في قراءة العداد عن الشيفت السابق وتم إرسال إشعار للمدير'
                : 'تم بدء الشيفت للعامل بنجاح',
            'discrepancy_detected' => $hasDiscrepancy,
            'data'                 => $shift->load(['worker:id,full_name,username', 'station:id,name', 'device:id,device_code,name']),
        ], 201);
    }

    public function endShift(Request $request, $id)
    {
        $validated = $request->validate([
            'closing_cash'          => 'nullable|numeric|min:0',
            'closing_meter_reading' => 'nullable|numeric|min:0',
            'closing_meter_image'   => 'nullable|image|max:20480',
        ]);

        $shift = WorkerShift::findOrFail($id);
        if ($shift->status !== 'active' || $shift->ended_at !== null) {
            return response()->json([
                'success' => false,
                'code'    => 'SHIFT_NOT_ACTIVE',
                'message' => 'هذا الشيفت مغلق بالفعل',
            ], 409);
        }

        $closingReading = isset($validated['closing_meter_reading']) && $validated['closing_meter_reading'] !== ''
            ? round((float) $validated['closing_meter_reading'], 2)
            : null;

        if ($closingReading !== null && $shift->opening_meter_reading !== null && $closingReading < (float) $shift->opening_meter_reading) {
            return response()->json([
                'success' => false,
                'message' => 'قراءة العداد النهائية لا يمكن أن تكون أقل من قراءة البداية (' . $shift->opening_meter_reading . ')',
            ], 422);
        }

        $before = [
            'status'                => $shift->status,
            'ended_at'              => $shift->ended_at?->toIso8601String(),
            'closing_cash'          => $shift->closing_cash,
            'closing_meter_reading' => $shift->closing_meter_reading,
        ];

        if ($request->hasFile('closing_meter_image')) {
            $shift->closing_meter_image = $request->file('closing_meter_image')->store('shift_meters', 'public');
        }

        $shift->ended_at     = now();
        $shift->closing_cash = $validated['closing_cash'] ?? 0;
        if ($closingReading !== null) {
            $shift->closing_meter_reading = $closingReading;
        }
        $shift->status       = 'closed';
        $shift->save();

        AuditService::log($request, 'shift.closed_by_admin', 'worker_shift', $shift->id, $before, [
            'status'                => $shift->status,
            'ended_at'              => $shift->ended_at?->toIso8601String(),
            'closing_cash'          => (float) $shift->closing_cash,
            'closing_meter_reading' => $shift->closing_meter_reading !== null ? (float) $shift->closing_meter_reading : null,
            'meter_liters'          => $shift->meterLiters(),
        ]);

        return response()->json([
            'success'      => true,
            'message'      => 'تم إنهاء الشيفت بنجاح',
            'meter_liters' => $shift->meterLiters(),
            'data'         => $shift->load(['worker:id,full_name,username', 'station:id,name', 'device:id,device_code,name']),
        ]);
    }

    /**
     * كشف حساب تفصيلي للعامل (الشيفتات + قراءات العداد + النقدية + عمليات التموين)
     * GET /super-admin/workers/{id}/statement?from=&to=
     */
    public function workerStatement(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'from' => 'nullable|date',
            'to'   => 'nullable|date|after_or_equal:from',
        ]);

        $worker = User::with('station:id,name')->findOrFail($id);
        $from   = $request->filled('from') ? $request->input('from') : null;
        $to     = $request->filled('to') ? $request->input('to') : null;

        $shiftsQuery = WorkerShift::with([
            'station:id,name',
            'device:id,device_code,name',
        ])->where('worker_id', $worker->id)->orderByDesc('started_at')->orderByDesc('id');

        $txQuery = FuelTransaction::with([
            'company:id,name',
            'vehicle:id,plate_number',
            'driver:id,name',
            'fuelType:id,name',
            'station:id,name',
        ])->where('attendant_id', $worker->id)->where('status', 'completed')->orderByDesc('created_at');

        if ($from) {
            $shiftsQuery->whereDate('started_at', '>=', $from);
            $txQuery->whereDate('created_at', '>=', $from);
        }
        if ($to) {
            $shiftsQuery->whereDate('started_at', '<=', $to);
            $txQuery->whereDate('created_at', '<=', $to);
        }

        $shifts = $shiftsQuery->get();
        $transactions = $txQuery->limit(500)->get();

        $totalOpeningCash = 0.0;
        $totalClosingCash = 0.0;
        $totalMeterLiters = 0.0;
        $discrepancyCount = 0;

        $shiftRows = $shifts->map(function (WorkerShift $shift) use (
            &$totalOpeningCash,
            &$totalClosingCash,
            &$totalMeterLiters,
            &$discrepancyCount
        ) {
            $openingCash = (float) ($shift->opening_cash ?? 0);
            $closingCash = $shift->closing_cash !== null ? (float) $shift->closing_cash : null;
            $meterLiters = $shift->meterLiters();

            $totalOpeningCash += $openingCash;
            if ($closingCash !== null) {
                $totalClosingCash += $closingCash;
            }
            if ($meterLiters !== null && $meterLiters >= 0) {
                $totalMeterLiters += $meterLiters;
            }
            if ($shift->has_meter_discrepancy) {
                $discrepancyCount++;
            }

            return [
                'id'                      => $shift->id,
                'status'                  => ($shift->status === 'active' && !$shift->ended_at) ? 'active' : 'closed',
                'station_name'            => $shift->station?->name ?? '—',
                'device_code'             => $shift->device?->device_code,
                'started_at'              => $shift->started_at?->toIso8601String(),
                'ended_at'                => $shift->ended_at?->toIso8601String(),
                'opening_meter_reading'   => $shift->opening_meter_reading !== null ? (float) $shift->opening_meter_reading : null,
                'closing_meter_reading'   => $shift->closing_meter_reading !== null ? (float) $shift->closing_meter_reading : null,
                'opening_meter_image_url' => $shift->openingMeterImageUrl(),
                'closing_meter_image_url' => $shift->closingMeterImageUrl(),
                'meter_liters'            => $meterLiters,
                'opening_cash'            => $openingCash,
                'closing_cash'            => $closingCash,
                'has_meter_discrepancy'   => (bool) $shift->has_meter_discrepancy,
                'meter_discrepancy'       => (float) ($shift->meter_discrepancy ?? 0),
                'discrepancy_note'        => $shift->discrepancy_note,
            ];
        })->values();

        $txTotalsQuery = FuelTransaction::where('attendant_id', $worker->id)->where('status', 'completed');
        if ($from) $txTotalsQuery->whereDate('created_at', '>=', $from);
        if ($to) $txTotalsQuery->whereDate('created_at', '<=', $to);
        $txTotals = $txTotalsQuery->selectRaw(
            'COUNT(*) as tx_count, COALESCE(SUM(liters), 0) as tx_liters, COALESCE(SUM(total_amount), 0) as total_sales'
        )->first();

        $txRows = $transactions->map(fn (FuelTransaction $tx) => [
            'id'               => $tx->id,
            'transaction_code' => $tx->transaction_code,
            'created_at'       => $tx->created_at?->toIso8601String(),
            'company_name'     => $tx->company?->name ?? '—',
            'plate_number'     => $tx->vehicle?->plate_number ?? '—',
            'driver_name'      => $tx->driver?->name ?? '—',
            'fuel_type_name'   => $tx->fuelType?->name ?? '—',
            'station_name'     => $tx->station?->name ?? '—',
            'liters'           => (float) $tx->liters,
            'total_amount'     => (float) $tx->total_amount,
            'verification_method' => $tx->verification_method,
        ])->values();

        return response()->json([
            'success' => true,
            'data'    => [
                'worker' => [
                    'id'           => $worker->id,
                    'full_name'    => $worker->full_name ?: $worker->username,
                    'username'     => $worker->username,
                    'station_name' => $worker->station?->name ?? '—',
                    'status'       => $worker->status,
                ],
                'period' => ['from' => $from, 'to' => $to],
                'summary' => [
                    'total_shifts'       => $shifts->count(),
                    'active_shifts'      => $shiftRows->where('status', 'active')->count(),
                    'closed_shifts'      => $shiftRows->where('status', 'closed')->count(),
                    'discrepancy_count'  => $discrepancyCount,
                    'tx_count'           => (int) ($txTotals->tx_count ?? 0),
                    'tx_liters'          => round((float) ($txTotals->tx_liters ?? 0), 2),
                    'meter_liters'       => round($totalMeterLiters, 2),
                    'total_sales'        => round((float) ($txTotals->total_sales ?? 0), 2),
                    'total_opening_cash' => round($totalOpeningCash, 2),
                    'total_closing_cash' => round($totalClosingCash, 2),
                ],
                'shifts'       => $shiftRows,
                'transactions' => $txRows,
            ],
        ]);
    }
}
