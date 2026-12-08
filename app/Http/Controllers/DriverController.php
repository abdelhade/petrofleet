<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\FuelTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DriverController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'driver_identifier' => ['required_without:driver_id', 'string', 'max:50'],
            'driver_id' => ['required_without:driver_identifier', 'integer', 'min:1'],
            'pin' => ['required', 'string', 'regex:/^\d{4,6}$/'],
        ]);
        $identifier = trim((string) ($validated['driver_identifier'] ?? $validated['driver_id']));

        return DB::transaction(function () use ($validated, $identifier): JsonResponse {
            $driver = ctype_digit($identifier)
                ? Driver::query()->lockForUpdate()->find((int) $identifier)
                : null;

            if (!$driver) {
                $phoneMatches = Driver::query()
                    ->where('phone', $identifier)
                    ->orderBy('id')
                    ->limit(2)
                    ->lockForUpdate()
                    ->get();

                if ($phoneMatches->count() > 1) {
                    return response()->json([
                        'success' => false,
                        'code' => 'DRIVER_PHONE_NOT_UNIQUE',
                        'message' => 'رقم الهاتف مرتبط بأكثر من سائق. استخدم رقم السائق الموضح لدى المسؤول',
                    ], 409);
                }

                $driver = $phoneMatches->first();
            }

            if (!$driver) {
                return response()->json([
                    'success' => false,
                    'code' => 'INVALID_DRIVER_CREDENTIALS',
                    'message' => 'رقم السائق أو كود PIN غير صحيح',
                ], 401);
            }

            if ($driver->status !== 'active') {
                return response()->json([
                    'success' => false,
                    'code' => 'DRIVER_INACTIVE',
                    'message' => 'تم إيقاف حساب السائق. يرجى مراجعة إدارة الشركة',
                ], 403);
            }

            if (! $driver->company || $driver->company->status !== 'active') {
                return response()->json([
                    'success' => false,
                    'code' => 'COMPANY_INACTIVE',
                    'message' => 'شركة السائق مؤرشفة أو غير متاحة',
                ], 403);
            }

            if ($driver->locked_until && $driver->locked_until->isFuture()) {
                $minutes = max(1, (int) ceil(now()->diffInSeconds($driver->locked_until) / 60));

                return response()->json([
                    'success' => false,
                    'code' => 'DRIVER_LOCKED_OUT',
                    'message' => "الحساب مقفل مؤقتاً. حاول مرة أخرى بعد {$minutes} دقيقة",
                ], 403);
            }

            if (!Hash::check($validated['pin'], $driver->pin_hash)) {
                $driver->failed_attempts++;
                if ($driver->failed_attempts >= 3) {
                    $driver->locked_until = now()->addMinutes(15);
                }
                $driver->save();

                $isLocked = $driver->failed_attempts >= 3;

                return response()->json([
                    'success' => false,
                    'code' => $isLocked ? 'DRIVER_LOCKED_OUT' : 'INVALID_DRIVER_CREDENTIALS',
                    'message' => $isLocked
                        ? 'تم قفل حساب السائق مؤقتاً لمدة 15 دقيقة بعد 3 محاولات خاطئة'
                        : 'رقم السائق أو كود PIN غير صحيح',
                ], $isLocked ? 403 : 401);
            }

            $driver->failed_attempts = 0;
            $driver->locked_until = null;
            $driver->save();

            return response()->json([
                'success' => true,
                'token' => $driver->createToken('petrofleet-driver', ['driver'])->plainTextToken,
                'user' => $this->driverProfile($driver),
            ]);
        });
    }

    public function dashboard(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        /** @var Driver $driver */
        $driver = $request->user();
        $limit = (int) ($validated['limit'] ?? 30);
        $completedTransactions = $driver->transactions()->where('status', 'completed');
        $monthTransactions = (clone $completedTransactions)
            ->where('created_at', '>=', now()->startOfMonth())
            ->where('created_at', '<=', now()->endOfMonth());

        $vehicles = $driver->whitelistedVehicles()
            ->with('fuelType:id,name')
            ->where('vehicles.status', 'active')
            ->orderBy('vehicles.plate_number')
            ->get()
            ->map(fn ($vehicle) => [
                'id' => $vehicle->id,
                'plate_number' => $vehicle->plate_number,
                'model' => $vehicle->model,
                'status' => $vehicle->status,
                'fuel_type_name' => $vehicle->fuelType?->name,
                'max_liters_per_tx' => (float) $vehicle->max_liters_per_tx,
                'daily_limit_liters' => (float) $vehicle->daily_limit_liters,
                'monthly_limit_liters' => (float) $vehicle->monthly_limit_liters,
            ]);

        $transactionPage = $this->transactionPage($driver, $limit);
        $transactions = $transactionPage->getCollection()
            ->map(fn (FuelTransaction $transaction) => $this->formatTransaction($transaction));

        return response()->json([
            'success' => true,
            'data' => [
                'driver' => $this->driverProfile($driver),
                'vehicles' => $vehicles,
                'summary' => [
                    'transactions_count' => (int) $completedTransactions->count(),
                    'liters' => (float) $completedTransactions->sum('liters'),
                    'amount' => (float) $completedTransactions->sum('total_amount'),
                    'month_transactions_count' => (int) $monthTransactions->count(),
                    'month_liters' => (float) $monthTransactions->sum('liters'),
                    'month_amount' => (float) $monthTransactions->sum('total_amount'),
                ],
                'transactions' => $transactions,
                'transactions_pagination' => $this->paginationData($transactionPage),
            ],
        ]);
    }

    public function transactions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        /** @var Driver $driver */
        $driver = $request->user();
        $transactionPage = $this->transactionPage($driver, (int) ($validated['per_page'] ?? 30));

        return response()->json([
            'success' => true,
            'data' => $transactionPage->getCollection()
                ->map(fn (FuelTransaction $transaction) => $this->formatTransaction($transaction))
                ->values(),
            'pagination' => $this->paginationData($transactionPage),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        return response()->json(['success' => true]);
    }

    private function driverProfile(Driver $driver): array
    {
        $driver->loadMissing('company:id,name');

        return [
            'id' => $driver->id,
            'role' => 'driver',
            'name' => $driver->name,
            'phone' => $driver->phone,
            'company_id' => $driver->company_id,
            'company_name' => $driver->company?->name,
            'status' => $driver->status,
        ];
    }

    private function transactionPage(Driver $driver, int $perPage): LengthAwarePaginator
    {
        return $driver->transactions()
            ->with([
                'vehicle:id,plate_number,model',
                'station:id,name',
                'fuelType:id,name',
            ])
            ->latest('created_at')
            ->paginate($perPage);
    }

    private function formatTransaction(FuelTransaction $transaction): array
    {
        return [
            'id' => $transaction->id,
            'transaction_code' => $transaction->transaction_code,
            'plate_number' => $transaction->vehicle?->plate_number,
            'vehicle_model' => $transaction->vehicle?->model,
            'station_name' => $transaction->station?->name,
            'fuel_type_name' => $transaction->fuelType?->name,
            'liters' => (float) $transaction->liters,
            'unit_price' => (float) $transaction->unit_price,
            'total_amount' => (float) $transaction->total_amount,
            'status' => $transaction->status,
            'created_at' => $transaction->created_at?->toIso8601String(),
        ];
    }

    private function paginationData(LengthAwarePaginator $page): array
    {
        return [
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
        ];
    }
}
