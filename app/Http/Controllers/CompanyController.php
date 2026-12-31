<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Vehicle;
use App\Models\NfcTag;
use App\Models\Driver;
use App\Models\FuelType;
use App\Models\CompanyFuelPrice;
use App\Models\FuelTransaction;
use App\Models\LedgerEntry;
use App\Models\VehiclePolicy;
use App\Models\NfcTagHistory;
use App\Services\AuditService;
use App\Services\NotificationService;
use App\Services\TransactionService;
use App\Services\StatementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class CompanyController extends Controller
{
    /**
     * Company Fleet Dashboard
     */
    public function dashboard(Request $request)
    {
        $companyId = $request->tenant_company_id;
        if (!$companyId) {
            return response()->json(['success' => false, 'message' => 'معرّف الشركة مطلوب'], 400);
        }

        $company = Company::findOrFail($companyId);
        $vehiclesCount = Vehicle::where('company_id', $companyId)->count();
        $driversCount = Driver::where('company_id', $companyId)->count();
        $nfcTagsCount = NfcTag::whereHas('vehicle', fn($q) => $q->where('company_id', $companyId))
            ->where('status', 'active')
            ->count();

        $monthUsage = FuelTransaction::where('company_id', $companyId)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->where('status', 'completed')
            ->selectRaw('COALESCE(SUM(liters), 0) as total_liters, COALESCE(SUM(total_amount), 0) as total_cost, COUNT(*) as tx_count')
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'company' => $company,
                'fleet' => [
                    'total_vehicles' => $vehiclesCount,
                    'total_drivers' => $driversCount,
                    'active_nfc_tags' => $nfcTagsCount,
                ],
                'monthUsage' => [
                    'total_liters_month' => (float) ($monthUsage->total_liters ?? 0),
                    'total_cost_month' => (float) ($monthUsage->total_cost ?? 0),
                    'total_transactions_month' => (int) ($monthUsage->tx_count ?? 0),
                ]
            ]
        ]);
    }

    public function fuelTypes()
    {
        return response()->json([
            'success' => true,
            'data' => FuelType::query()
                ->orderBy('id')
                ->get(['id', 'name', 'price_per_liter']),
        ]);
    }

    /**
     * List Vehicles
     */
    public function vehicles(Request $request)
    {
        $companyId = $request->tenant_company_id;

        $vehicles = Vehicle::with(['company:id,name', 'fuelType', 'nfcTag', 'whitelistedDrivers:id,name,company_id'])
            ->where('company_id', $companyId)
            ->withSum(['transactions as consumed_month_liters' => function ($q) {
                $q->whereMonth('created_at', now()->month)
                  ->whereYear('created_at', now()->year)
                  ->where('status', 'completed');
            }], 'liters')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($v) {
                return [
                    'id' => $v->id,
                    'company_name' => $v->company?->name,
                    'plate_number' => $v->plate_number,
                    'model' => $v->model,
                    'fuel_type_id' => $v->fuel_type_id,
                    'fuel_name' => $v->fuelType?->name,
                    'fuel_code' => $v->fuelType?->code,
                    'price_per_liter' => $v->fuelType?->price_per_liter,
                    'tag_uid' => $v->nfcTag?->tag_uid,
                    'qr_payload' => $v->qrPayload(),
                    'max_liters_per_tx' => $v->max_liters_per_tx,
                    'daily_limit_liters' => $v->daily_limit_liters,
                    'monthly_limit_liters' => $v->monthly_limit_liters,
                    'consumed_month_liters' => (float) ($v->consumed_month_liters ?? 0),
                    'whitelisted_driver_ids' => $v->whitelistedDrivers->pluck('id')->map(fn ($id) => (int) $id)->values()->toArray(),
                    'whitelisted_driver_names' => $v->whitelistedDrivers->pluck('name')->implode('، '),
                    'status' => $v->status,
                ];
            });

        return response()->json(['success' => true, 'data' => $vehicles]);
    }

    /**
     * Store Vehicle
     */
    public function storeVehicle(Request $request)
    {
        $companyId = $request->tenant_company_id;

        $request->validate([
            'plate_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('vehicles', 'plate_number')->where('company_id', $companyId),
            ],
            'model' => 'required|string|max:100',
            'fuel_type_id' => 'required|exists:fuel_types,id',
        ]);

        return DB::transaction(function () use ($request, $companyId) {
            $vehicle = Vehicle::create([
                'company_id' => $companyId,
                'plate_number' => trim($request->plate_number),
                'model' => trim($request->model),
                'fuel_type_id' => $request->fuel_type_id,
                'max_liters_per_tx' => $request->max_liters_per_tx ?? 80,
                'daily_limit_liters' => $request->daily_limit_liters ?? 150,
                'monthly_limit_liters' => $request->monthly_limit_liters ?? 2000,
                'status' => 'active',
            ]);

            if ($request->filled('nfc_tag_uid')) {
                NfcTag::create([
                    'tag_uid' => trim($request->nfc_tag_uid),
                    'vehicle_id' => $vehicle->id,
                    'tag_type' => 'NTAG424_DNA',
                    'status' => 'active',
                ]);
            }

            // ---- إشعارات ----
            $company = Company::find($companyId);
            if ($company) {
                $addedBy = $request->user()->full_name ?? $request->user()->username ?? 'مدير الشركة';
                NotificationService::notifyNewVehicleAdded($vehicle, $company, $addedBy);
            }

            return response()->json(['success' => true, 'message' => 'تم إضافة السيارة بنجاح', 'vehicleId' => $vehicle->id]);
        });
    }

    public function updateVehicle(Request $request, $id)
    {
        $companyId = $request->tenant_company_id;
        $request->validate([
            'model' => 'nullable|string|max:100',
            'fuel_type_id' => 'nullable|exists:fuel_types,id',
            'max_liters_per_tx' => 'nullable|numeric|min:0.5',
            'daily_limit_liters' => 'nullable|numeric|min:0',
            'monthly_limit_liters' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,suspended',
        ]);

        $vehicle = Vehicle::where('id', $id)
            ->where('company_id', $companyId)
            ->firstOrFail();
        $before = $vehicle->only([
            'model', 'fuel_type_id', 'max_liters_per_tx',
            'daily_limit_liters', 'monthly_limit_liters', 'status',
        ]);
        $vehicle->fill($request->only([
            'model', 'fuel_type_id', 'max_liters_per_tx',
            'daily_limit_liters', 'monthly_limit_liters', 'status',
        ]));
        $vehicle->save();

        AuditService::record(
            $request,
            'vehicle.updated',
            'vehicle',
            $vehicle->id,
            ['before' => $before, 'after' => $vehicle->only([
                'model', 'fuel_type_id', 'max_liters_per_tx',
                'daily_limit_liters', 'monthly_limit_liters', 'status',
            ])]
        );

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث بيانات المركبة بنجاح',
        ]);
    }

    /**
     * Pair NFC Tag to Vehicle
     */
    public function pairNfcTag(Request $request, $id)
    {
        return $this->assignNfcTag($request, (int) $id);
    }

    public function storeCard(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|integer',
        ]);

        return $this->assignNfcTag($request, (int) $validated['vehicle_id']);
    }

    private function assignNfcTag(Request $request, int $vehicleId)
    {
        $companyId = $request->tenant_company_id;
        $validated = $request->validate([
            'tag_uid' => 'required|string|max:100',
            'tag_type' => 'nullable|string|max:50',
        ]);
        $tagUid = trim($validated['tag_uid']);

        return DB::transaction(function () use ($request, $companyId, $vehicleId, $tagUid, $validated) {
            $vehicle = Vehicle::where('id', $vehicleId)
                ->where('company_id', $companyId)
                ->lockForUpdate()
                ->firstOrFail();
            $existing = NfcTag::where('tag_uid', $tagUid)->lockForUpdate()->first();
            $currentTag = NfcTag::where('vehicle_id', $vehicle->id)->lockForUpdate()->first();
            if ($currentTag?->tag_uid === $tagUid && $currentTag->status === 'active') {
                return response()->json([
                    'success' => true,
                    'message' => 'بطاقة NFC مرتبطة بالفعل بهذه السيارة',
                    'cardId' => $currentTag->id,
                ]);
            }

            if ($existing) {
                return response()->json([
                    'success' => false,
                    'message' => 'رمز بطاقة NFC مستخدم أو ملغى ولا يمكن ربطه مرة أخرى',
                ], 409);
            }

            if ($currentTag) {
                $currentTag->update(['vehicle_id' => null, 'status' => 'revoked']);
                NfcTagHistory::create([
                    'nfc_tag_id' => $currentTag->id,
                    'tag_uid' => $currentTag->tag_uid,
                    'vehicle_id' => $vehicle->id,
                    'action' => 'replaced',
                    'performed_by' => $request->user()->id,
                    'reason' => 'تم استبدال البطاقة',
                    'created_at' => now(),
                ]);
            }

            $tag = NfcTag::create([
                'tag_uid' => $tagUid,
                'vehicle_id' => $vehicle->id,
                'tag_type' => $validated['tag_type'] ?? 'NTAG424_DNA',
                'status' => 'active',
            ]);

            NfcTagHistory::create([
                'nfc_tag_id' => $tag->id,
                'tag_uid' => $tag->tag_uid,
                'vehicle_id' => $vehicle->id,
                'action' => 'paired',
                'performed_by' => $request->user()->id,
                'created_at' => now(),
            ]);
            AuditService::record($request, 'nfc_tag.paired', 'nfc_tag', $tag->id, [
                'vehicle_id' => $vehicle->id,
                'tag_uid' => $tag->tag_uid,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'تم ربط بطاقة NFC بالسيارة بنجاح',
                'cardId' => $tag->id,
            ], 201);
        });
    }

    public function cards(Request $request)
    {
        $companyId = $request->tenant_company_id;
        $cards = NfcTag::with(['vehicle'])
            ->whereHas('vehicle', fn ($q) => $q->where('company_id', $companyId))
            ->orderByDesc('created_at')
            ->paginate((int) ($request->limit ?? 50));

        return response()->json(['success' => true, 'data' => $cards]);
    }

    public function qrCodes(Request $request)
    {
        $vehicles = Vehicle::where('company_id', $request->tenant_company_id)
            ->orderBy('plate_number')
            ->get()
            ->map(fn (Vehicle $vehicle) => [
                'id' => $vehicle->id,
                'plate_number' => $vehicle->plate_number,
                'model' => $vehicle->model,
                'status' => $vehicle->status,
                'qr_payload' => $vehicle->qrPayload(),
            ]);

        return response()->json(['success' => true, 'data' => $vehicles]);
    }

    public function updateCard(Request $request, $id)
    {
        $companyId = $request->tenant_company_id;
        $request->validate([
            'status' => 'required|in:active,suspended,revoked,lost,replaced',
            'reason' => 'nullable|string|max:255',
            'replacement_tag_uid' => 'required_if:status,replaced|string|max:100',
        ]);

        $tag = NfcTag::where('id', $id)
            ->whereHas('vehicle', fn ($q) => $q->where('company_id', $companyId))
            ->firstOrFail();

        return DB::transaction(function () use ($request, $tag) {
            $oldVehicleId = $tag->vehicle_id;

            if ($request->status === 'replaced') {
                $replacementUid = trim((string) $request->replacement_tag_uid);
                $taken = NfcTag::where('tag_uid', $replacementUid)
                    ->where('id', '!=', $tag->id)
                    ->where('status', 'active')
                    ->exists();
                if ($taken) {
                    return response()->json([
                        'success' => false,
                        'code' => 'TAG_ALREADY_ASSIGNED',
                        'message' => 'شريحة الاستبدال مرتبطة بالفعل بمركبة',
                    ], 409);
                }

                $tag->status = 'replaced';
                $tag->vehicle_id = null;
                $tag->save();

                $replacement = NfcTag::updateOrCreate(
                    ['tag_uid' => $replacementUid],
                    [
                        'vehicle_id' => $oldVehicleId,
                        'tag_type' => 'NTAG424_DNA',
                        'status' => 'active',
                    ]
                );
            } else {
                $tag->status = $request->status;
                $tag->save();
                $replacement = null;
            }

            NfcTagHistory::create([
                'nfc_tag_id' => $tag->id,
                'tag_uid' => $tag->tag_uid,
                'vehicle_id' => $oldVehicleId,
                'action' => $request->status,
                'performed_by' => $request->user()->id,
                'reason' => $request->reason,
                'created_at' => now(),
            ]);

            AuditService::record(
                $request,
                'nfc_card.status_changed',
                'nfc_tag',
                $tag->id,
                ['status' => $request->status, 'reason' => $request->reason]
            );

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث حالة بطاقة NFC',
                'replacement_tag_id' => $replacement?->id,
            ]);
        });
    }

    public function updateVehiclePolicy(Request $request, $id)
    {
        $companyId = $request->tenant_company_id;
        $request->validate([
            'allowed_stations' => 'nullable|array',
            'allowed_stations.*' => 'integer',
            'allowed_days' => 'nullable|array',
            'allowed_days.*' => 'integer|between:0,6',
            'allowed_time_from' => 'nullable|date_format:H:i',
            'allowed_time_to' => 'nullable|date_format:H:i',
            'status' => 'nullable|in:active,suspended',
        ]);

        $vehicle = Vehicle::where('id', $id)->where('company_id', $companyId)->firstOrFail();
        $policy = VehiclePolicy::updateOrCreate(
            ['vehicle_id' => $vehicle->id],
            [
                'allowed_stations' => $request->input('allowed_stations'),
                'allowed_days' => $request->input('allowed_days'),
                'allowed_time_from' => $request->input('allowed_time_from'),
                'allowed_time_to' => $request->input('allowed_time_to'),
                'status' => $request->input('status', 'active'),
            ]
        );

        AuditService::record(
            $request,
            'vehicle_policy.updated',
            'vehicle',
            $vehicle->id,
            ['allowed_stations' => $policy->allowed_stations, 'allowed_days' => $policy->allowed_days]
        );

        return response()->json(['success' => true, 'message' => 'تم تحديث سياسة المركبة بنجاح', 'data' => $policy]);
    }

    /**
     * List Drivers
     */
    public function drivers(Request $request)
    {
        $companyId = $request->tenant_company_id;

        $drivers = Driver::with('whitelistedVehicles')
            ->withCount('transactions as total_trips')
            ->where('company_id', $companyId)
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($d) {
                return [
                    'id' => $d->id,
                    'name' => $d->name,
                    'phone' => $d->phone,
                    'national_id' => $d->national_id,
                    'failed_attempts' => $d->failed_attempts,
                    'locked_until' => $d->locked_until,
                    'is_locked' => $d->locked_until && $d->locked_until > now(),
                    'whitelisted_vehicle_ids' => $d->whitelistedVehicles->pluck('id')->map(fn ($id) => (int) $id)->values()->toArray(),
                    'whitelisted_vehicle_names' => $d->whitelistedVehicles->pluck('plate_number')->implode('، '),
                    'total_trips' => $d->total_trips,
                    'status' => $d->status,
                ];
            });

        return response()->json(['success' => true, 'data' => $drivers]);
    }

    /**
     * Store Driver
     */
    public function storeDriver(Request $request)
    {
        $companyId = $request->tenant_company_id;

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'phone' => 'nullable|string|max:50',
            'national_id' => 'nullable|string|max:50',
            'pin' => ['required', 'regex:/^\d{4,6}$/'],
            'whitelisted_vehicle_ids' => ['nullable', 'array'],
            'whitelisted_vehicle_ids.*' => ['integer', Rule::exists('vehicles', 'id')->where('company_id', $companyId)],
        ]);

        return DB::transaction(function () use ($request, $validated, $companyId) {
            $driver = Driver::create([
                'company_id' => $companyId,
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

            // ---- إشعارات ----
            $company = Company::find($companyId);
            if ($company) {
                $addedBy = $request->user()->full_name ?? $request->user()->username ?? 'مدير الشركة';
                NotificationService::notifyNewDriverAdded($driver, $company, $addedBy);
            }

            return response()->json(['success' => true, 'message' => 'تم إضافة السائق وتشفير كود PIN بنجاح', 'driverId' => $driver->id]);
        });
    }

    public function updateDriver(Request $request, $id)
    {
        $companyId = $request->tenant_company_id;
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:150',
            'phone' => 'nullable|string|max:50',
            'national_id' => 'nullable|string|max:50',
            'status' => 'nullable|in:active,suspended',
            'pin' => ['nullable', 'regex:/^\d{4,6}$/'],
            'whitelisted_vehicle_ids' => ['nullable', 'array'],
            'whitelisted_vehicle_ids.*' => ['integer', Rule::exists('vehicles', 'id')->where('company_id', $companyId)],
        ]);

        $driver = Driver::where('id', $id)
            ->where('company_id', $companyId)
            ->firstOrFail();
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
     * Reset Driver PIN & Unlock
     */
    public function resetDriverPin(Request $request, $id)
    {
        $companyId = $request->tenant_company_id;
        $request->validate(['pin' => ['required', 'regex:/^\d{4,6}$/']]);

        $driver = Driver::where('id', $id)->where('company_id', $companyId)->firstOrFail();
        $driver->pin_hash = Hash::make((string) $request->pin);
        $driver->failed_attempts = 0;
        $driver->locked_until = null;
        $driver->save();

        AuditService::record(
            $request,
            'driver.pin_reset',
            'driver',
            $driver->id,
            ['company_id' => $companyId]
        );

        return response()->json(['success' => true, 'message' => 'تم تحديث كود PIN السائق وإلغاء القفل المؤقت']);
    }

    /**
     * Transactions Log for Company
     */
    public function transactions(Request $request)
    {
        $companyId = $request->tenant_company_id;

        $transactions = FuelTransaction::with(['station', 'attendant', 'vehicle', 'driver', 'fuelType'])
            ->where('company_id', $companyId)
            ->orderBy('created_at', 'desc')
            ->limit((int) ($request->limit ?? 50))
            ->get()
            ->map(function ($tx) {
                return [
                    'id' => $tx->id,
                    'transaction_code' => $tx->transaction_code,
                    'created_at' => $tx->created_at,
                    'station_name' => $tx->station?->name,
                    'plate_number' => $tx->vehicle?->plate_number,
                    'vehicle_model' => $tx->vehicle?->model,
                    'driver_name' => $tx->driver?->name,
                    'fuel_type_name' => $tx->fuelType?->name,
                    'liters' => $tx->liters,
                    'unit_price' => $tx->unit_price,
                    'total_amount' => $tx->total_amount,
                    'odometer_image_url' => $tx->odometerImageUrl(),
                ];
            });

        return response()->json(['success' => true, 'data' => $transactions]);
    }

    /**
     * Financial Ledger Log for Company
     */
    public function ledger(Request $request)
    {
        $companyId = $request->tenant_company_id;

        $ledger = LedgerEntry::with(['transaction', 'creator'])
            ->where('company_id', $companyId)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($l) {
                return [
                    'id' => $l->id,
                    'created_at' => $l->created_at,
                    'entry_type' => $l->entry_type,
                    'amount' => $l->amount,
                    'balance_after' => $l->balance_after,
                    'description' => $l->description,
                    'transaction_code' => $l->transaction?->transaction_code,
                ];
            });

        return response()->json(['success' => true, 'data' => $ledger]);
    }

    /**
     * كشف حساب مفصّل بفلاتر للشركة (company_admin + super_admin)
     * GET /company/statement?from=&to=&type=&fuel_type_id=&per_page=
     */
    public function statement(Request $request): \Illuminate\Http\JsonResponse
    {
        $companyId = $request->tenant_company_id;
        if (! $companyId) {
            return response()->json(['success' => false, 'message' => 'معرّف الشركة مطلوب'], 400);
        }

        $request->validate([
            'from'         => 'nullable|date',
            'to'           => 'nullable|date|after_or_equal:from',
            'type'         => 'nullable|in:all,credit,debit',
            'fuel_type_id' => 'nullable|integer|exists:fuel_types,id',
            'per_page'     => 'nullable|integer|min:10|max:500',
        ]);

        $company = Company::findOrFail($companyId);

        return response()->json([
            'success' => true,
            'data'    => StatementService::build(
                $company,
                $request->input('from'),
                $request->input('to'),
                $request->input('type', 'all'),
                $request->input('fuel_type_id'),
                (int) $request->input('per_page', 50)
            ),
        ]);
    }

    public function wallet(Request $request)
    {
        $companyId = $request->tenant_company_id;
        if (!$companyId) {
            return response()->json(['success' => false, 'message' => 'معرّف الشركة مطلوب'], 400);
        }

        $company = Company::findOrFail($companyId);

        $fuelPrices = CompanyFuelPrice::with('fuelType')
            ->where('company_id', $companyId)
            ->get()
            ->map(fn ($fp) => [
                'fuel_type_id'   => $fp->fuel_type_id,
                'fuel_type_name' => $fp->fuelType?->name,
                'price_per_liter'=> (float) $fp->price_per_liter,
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'company' => [
                    'id'           => $company->id,
                    'name'         => $company->name,
                    'billing_type' => $company->billing_type,
                    'balance'      => (float) $company->balance,
                    'credit_limit' => (float) $company->credit_limit,
                    'available'    => $company->billing_type === 'prepaid'
                        ? (float) $company->balance
                        : (float) $company->balance + (float) $company->credit_limit,
                ],
                'fuel_prices'    => $fuelPrices,
                'reconciliation' => TransactionService::reconciliation((int) $companyId),
            ],
        ]);
    }

    /**
     * Bulk Import Vehicles & Drivers via Excel / JSON
     */
    public function bulkImport(Request $request)
    {
        $companyId = $request->tenant_company_id;
        $vehicles = $request->input('vehicles', []);
        $drivers = $request->input('drivers', []);

        return DB::transaction(function () use ($companyId, $vehicles, $drivers) {
            $importedVehicles = 0;
            $importedDrivers = 0;

            if (is_array($vehicles) && count($vehicles) > 0) {
                $fuels = FuelType::all();
                $fuelMap = [];
                foreach ($fuels as $f) {
                    $fuelMap[strtolower($f->code)] = $f->id;
                    $fuelMap[strtolower($f->name)] = $f->id;
                }
                $defaultFuelId = $fuels->first()?->id;

                foreach ($vehicles as $v) {
                    if (empty($v['plate_number'])) {
                        continue;
                    }
                    $plate = trim($v['plate_number']);
                    $fuelKey = strtolower($v['fuel_type'] ?? 'diesel');
                    $fuelTypeId = $fuelMap[$fuelKey] ?? $defaultFuelId;

                    $vehicle = Vehicle::updateOrCreate(
                        ['company_id' => $companyId, 'plate_number' => $plate],
                        [
                            'model' => $v['model'] ?? 'سيارة أسطول',
                            'fuel_type_id' => $fuelTypeId,
                            'max_liters_per_tx' => $v['max_liters_per_tx'] ?? 80,
                            'daily_limit_liters' => $v['daily_limit_liters'] ?? 150,
                            'monthly_limit_liters' => $v['monthly_limit_liters'] ?? 2000,
                            'status' => 'active',
                        ]
                    );
                    $importedVehicles++;

                    if (!empty($v['nfc_tag_uid'])) {
                        $tagUid = trim($v['nfc_tag_uid']);
                        NfcTag::updateOrCreate(
                            ['tag_uid' => $tagUid],
                            [
                                'vehicle_id' => $vehicle->id,
                                'tag_type' => 'NTAG424_DNA',
                                'status' => 'active',
                            ]
                        );
                    }
                }
            }

            if (is_array($drivers) && count($drivers) > 0) {
                foreach ($drivers as $d) {
                    if (empty($d['name']) || empty($d['pin'])) {
                        continue;
                    }
                    Driver::create([
                        'company_id' => $companyId,
                        'name' => trim($d['name']),
                        'national_id' => $d['national_id'] ?? null,
                        'phone' => $d['phone'] ?? null,
                        'pin_hash' => Hash::make((string) $d['pin']),
                        'status' => 'active',
                    ]);
                    $importedDrivers++;
                }
            }

            return response()->json([
                'success' => true,
                'message' => "تم الاستيراد بنجاح: {$importedVehicles} سيارة و {$importedDrivers} سائق",
                'importedVehicles' => $importedVehicles,
                'importedDrivers' => $importedDrivers,
            ]);
        });
    }
}
