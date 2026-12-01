<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Station;
use App\Models\User;
use App\Models\FuelType;
use App\Models\FuelPriceHistory;
use App\Models\FuelTransaction;
use App\Models\LedgerEntry;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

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
            ->with(['users' => function ($q) {
                $q->where('role', 'company_admin');
            }])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($c) {
                return [
                    'id' => $c->id,
                    'name' => $c->name,
                    'tax_number' => $c->tax_number,
                    'billing_type' => $c->billing_type,
                    'balance' => $c->balance,
                    'credit_limit' => $c->credit_limit,
                    'status' => $c->status,
                    'vehicle_count' => $c->vehicles_count,
                    'driver_count' => $c->drivers_count,
                    'admin_username' => $c->users->first()?->username,
                ];
            });

        return response()->json(['success' => true, 'data' => $companies]);
    }

    /**
     * Store New Company & Default Admin
     */
    public function storeCompany(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:150',
            'admin_username' => 'required|string|unique:users,username',
            'admin_password' => 'required|string|min:6',
            'billing_type' => 'nullable|in:prepaid,postpaid',
            'initial_balance' => 'nullable|numeric',
            'credit_limit' => 'nullable|numeric',
        ]);

        return DB::transaction(function () use ($request) {
            $company = Company::create([
                'name' => trim($request->name),
                'tax_number' => $request->tax_number,
                'billing_type' => $request->billing_type ?? 'prepaid',
                'balance' => $request->initial_balance ?? 0.00,
                'credit_limit' => $request->credit_limit ?? 0.00,
                'status' => 'active',
            ]);

            User::create([
                'role' => 'company_admin',
                'company_id' => $company->id,
                'username' => trim($request->admin_username),
                'password_hash' => Hash::make($request->admin_password),
                'full_name' => $request->admin_name ?? "مسؤول {$company->name}",
                'phone' => $request->admin_phone,
                'status' => 'active',
            ]);

            if ((float) $request->initial_balance > 0) {
                LedgerEntry::create([
                    'company_id' => $company->id,
                    'entry_type' => 'credit',
                    'amount' => $request->initial_balance,
                    'balance_after' => $request->initial_balance,
                    'description' => 'رصيد افتتاحي عند تكويد الشركة',
                    'created_by' => $request->user()->id,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'تم إنشاء الشركة وتكويد حساب مدير الأسطول بنجاح',
                'companyId' => $company->id,
            ]);
        });
    }

    /**
     * Update Company Status or Credit Limit
     */
    public function updateCompany(Request $request, $id)
    {
        $company = Company::findOrFail($id);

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

        return response()->json(['success' => true, 'message' => 'تم تحديث بيانات الشركة بنجاح']);
    }

    /**
     * Top-up Balance (Deposit)
     */
    public function deposit(Request $request, $id)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'description' => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $company = Company::where('id', $id)->lockForUpdate()->firstOrFail();
            $newBalance = round($company->balance + $request->amount, 2);

            $company->balance = $newBalance;
            $company->save();

            LedgerEntry::create([
                'company_id' => $company->id,
                'entry_type' => 'credit',
                'amount' => $request->amount,
                'balance_after' => $newBalance,
                'description' => $request->description ?? 'إيداع نقدي / تحويل بنكي لتغذية الرصيد',
                'created_by' => $request->user()->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => "تم إضافة مبلغ {$request->amount} ج.م للرصيد بنجاح",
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

        return response()->json(['success' => true, 'message' => 'تم إضافة المحطة بنجاح', 'stationId' => $station->id]);
    }

    /**
     * Store Attendant Account
     */
    public function storeAttendant(Request $request)
    {
        $request->validate([
            'station_id' => 'required|exists:stations,id',
            'username' => 'required|string|unique:users,username',
            'password' => 'required|string|min:6',
            'full_name' => 'required|string',
        ]);

        $attendant = User::create([
            'role' => 'attendant',
            'station_id' => $request->station_id,
            'username' => trim($request->username),
            'password_hash' => Hash::make($request->password),
            'full_name' => $request->full_name,
            'phone' => $request->phone,
            'status' => 'active',
        ]);

        return response()->json(['success' => true, 'message' => 'تم إنشاء حساب عامل المحطة بنجاح', 'attendantId' => $attendant->id]);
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

            return response()->json(['success' => true, 'message' => 'تم تحديث سعر الوقود الرسمي وتسجيله في السجل التاريخي']);
        });
    }

    /**
     * List all Transactions across all Stations & Companies
     */
    public function transactions(Request $request)
    {
        $query = FuelTransaction::with(['company', 'station', 'attendant', 'vehicle', 'driver', 'fuelType'])
            ->orderBy('created_at', 'desc');

        if ($request->has('is_flagged')) {
            $query->where('is_flagged', filter_var($request->is_flagged, FILTER_VALIDATE_BOOLEAN));
        }
        if ($request->filled('station_id')) {
            $query->where('station_id', $request->station_id);
        }
        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        $transactions = $query->limit((int) ($request->limit ?? 50))->get()->map(function ($tx) {
            return [
                'id' => $tx->id,
                'transaction_code' => $tx->transaction_code,
                'created_at' => $tx->created_at,
                'company_name' => $tx->company?->name,
                'plate_number' => $tx->vehicle?->plate_number,
                'vehicle_model' => $tx->vehicle?->model,
                'station_name' => $tx->station?->name,
                'attendant_name' => $tx->attendant?->full_name,
                'driver_name' => $tx->driver?->name,
                'fuel_type_name' => $tx->fuelType?->name,
                'liters' => $tx->liters,
                'unit_price' => $tx->unit_price,
                'total_amount' => $tx->total_amount,
                'distance_to_station_meters' => $tx->distance_to_station_meters,
                'is_flagged' => $tx->is_flagged,
                'flag_reason' => $tx->flag_reason,
            ];
        });

        return response()->json(['success' => true, 'data' => $transactions]);
    }
}
