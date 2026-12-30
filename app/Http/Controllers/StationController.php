<?php

namespace App\Http\Controllers;

use App\Models\FuelTransaction;
use App\Models\PosDevice;
use App\Models\User;
use Illuminate\Http\Request;

class StationController extends Controller
{
    public function dashboard(Request $request)
    {
        $stationId = $this->stationId($request);

        $today = FuelTransaction::where('station_id', $stationId)
            ->whereDate('created_at', today())
            ->where('status', 'completed')
            ->selectRaw('COUNT(*) as tx_count, COALESCE(SUM(liters), 0) as liters, COALESCE(SUM(total_amount), 0) as sales')
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'station_id' => $stationId,
                'today' => [
                    'transactions' => (int) ($today->tx_count ?? 0),
                    'liters' => (float) ($today->liters ?? 0),
                    'sales' => (float) ($today->sales ?? 0),
                ],
                'active_workers' => User::where('station_id', $stationId)
                    ->where('role', 'attendant')
                    ->where('status', 'active')
                    ->count(),
            ],
        ]);
    }

    public function workers(Request $request)
    {
        $stationId = $this->stationId($request);
        $workers = User::where('station_id', $stationId)
            ->whereIn('role', ['attendant', 'worker', 'station_admin'])
            ->orderBy('full_name')
            ->get();

        return response()->json(['success' => true, 'data' => $workers]);
    }

    public function companies(Request $request)
    {
        $stationId = $this->stationId($request);
        $companies = FuelTransaction::with('company')
            ->where('station_id', $stationId)
            ->select('company_id')
            ->distinct()
            ->get()
            ->pluck('company')
            ->filter()
            ->values();

        return response()->json(['success' => true, 'data' => $companies]);
    }

    public function transactions(Request $request)
    {
        $stationId = $this->stationId($request);
        $transactions = FuelTransaction::with(['company', 'vehicle', 'driver', 'attendant', 'fuelType'])
            ->where('station_id', $stationId)
            ->orderByDesc('created_at')
            ->paginate((int) ($request->limit ?? 50));

        $transactions->through(function (FuelTransaction $tx): array {
            $data = $tx->toArray();
            $data['odometer_image_url'] = $tx->odometerImageUrl();
            return $data;
        });

        return response()->json(['success' => true, 'data' => $transactions]);
    }

    public function devices(Request $request)
    {
        $query = PosDevice::with('station')->orderBy('station_id')->orderBy('name');

        if ($request->user()->hasAnyRole(['attendant', 'worker', 'station_admin'])) {
            $query->where('station_id', $this->stationId($request));
        } elseif ($request->filled('station_id')) {
            $query->where('station_id', (int) $request->station_id);
        }

        $devices = $query->get()->map(fn (PosDevice $device): array => [
            'id' => $device->id,
            'station_id' => $device->station_id,
            'station_name' => $device->station?->name,
            'device_code' => $device->device_code,
            'name' => $device->name,
            'status' => $device->status,
        ]);

        return response()->json(['success' => true, 'data' => $devices]);
    }

    private function stationId(Request $request): ?int
    {
        $user = $request->user();
        if ($user->hasAnyRole(['attendant', 'worker', 'station_admin'])) {
            return $user->station_id ? (int) $user->station_id : null;
        }

        return $request->filled('station_id') ? (int) $request->station_id : null;
    }
}
