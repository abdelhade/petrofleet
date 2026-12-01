<?php

namespace App\Http\Controllers;

use App\Models\FuelTransaction;
use App\Models\PosDevice;
use App\Models\WorkerShift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkerController extends Controller
{
    public function activeShift(Request $request)
    {
        $shift = $this->currentShift($request);

        return response()->json([
            'success' => true,
            'data' => $shift,
        ]);
    }

    public function startShift(Request $request)
    {
        $user = $request->user();
        if (!$user->station_id) {
            return response()->json(['success' => false, 'message' => 'حساب العامل غير مرتبط بمحطة'], 400);
        }

        $request->validate([
            'device_code' => 'required|string|max:100',
            'opening_cash' => 'nullable|numeric|min:0',
        ]);

        if ($this->currentShift($request)) {
            return response()->json(['success' => false, 'code' => 'SHIFT_ALREADY_ACTIVE', 'message' => 'يوجد شيفت نشط بالفعل'], 409);
        }

        $device = PosDevice::where('station_id', $user->station_id)
            ->where('device_code', trim($request->device_code))
            ->where('status', 'active')
            ->first();

        if (!$device) {
            return response()->json([
                'success' => false,
                'code' => 'DEVICE_NOT_APPROVED',
                'message' => 'الجهاز غير معتمد لهذه المحطة',
            ], 403);
        }

        $shift = WorkerShift::create([
            'worker_id' => $user->id,
            'station_id' => $user->station_id,
            'device_id' => $device->id,
            'started_at' => now(),
            'opening_cash' => $request->opening_cash ?? 0,
            'status' => 'active',
            'created_at' => now(),
        ]);

        $device->last_seen_at = now();
        $device->save();

        return response()->json([
            'success' => true,
            'message' => 'تم بدء الشيفت بنجاح',
            'data' => $shift->load('device'),
        ]);
    }

    public function endShift(Request $request)
    {
        $shift = $this->currentShift($request);
        if (!$shift) {
            return response()->json(['success' => false, 'code' => 'SHIFT_NOT_ACTIVE', 'message' => 'لا يوجد شيفت نشط'], 409);
        }

        $request->validate(['closing_cash' => 'nullable|numeric|min:0']);

        $shift->ended_at = now();
        $shift->closing_cash = $request->closing_cash ?? 0;
        $shift->status = 'closed';
        $shift->save();

        return response()->json([
            'success' => true,
            'message' => 'تم إغلاق الشيفت بنجاح',
            'data' => $shift,
        ]);
    }

    public function shiftSummary(Request $request)
    {
        $shift = $this->currentShift($request);
        if (!$shift) {
            return response()->json(['success' => false, 'code' => 'SHIFT_NOT_ACTIVE', 'message' => 'لا يوجد شيفت نشط'], 409);
        }

        $summary = FuelTransaction::where('station_id', $shift->station_id)
            ->where('attendant_id', $shift->worker_id)
            ->where('created_at', '>=', $shift->started_at)
            ->where('status', 'completed')
            ->selectRaw('COUNT(*) as tx_count, COALESCE(SUM(liters), 0) as liters, COALESCE(SUM(total_amount), 0) as total_amount')
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'shift' => $shift,
                'transactions' => (int) ($summary->tx_count ?? 0),
                'liters' => (float) ($summary->liters ?? 0),
                'sales' => (float) ($summary->total_amount ?? 0),
            ],
        ]);
    }

    public function history(Request $request)
    {
        $user = $request->user();
        $transactions = FuelTransaction::with(['vehicle', 'driver', 'fuelType', 'station'])
            ->where('attendant_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate((int) ($request->limit ?? 50));

        return response()->json(['success' => true, 'data' => $transactions]);
    }

    public function receipt(Request $request, $id)
    {
        $transaction = FuelTransaction::with(['company', 'station', 'attendant', 'vehicle', 'driver', 'fuelType'])
            ->where('id', $id)
            ->where('attendant_id', $request->user()->id)
            ->firstOrFail();

        return response()->json(['success' => true, 'data' => $transaction]);
    }

    private function currentShift(Request $request): ?WorkerShift
    {
        return WorkerShift::with('device')
            ->where('worker_id', $request->user()->id)
            ->where('status', 'active')
            ->whereNull('ended_at')
            ->latest('started_at')
            ->first();
    }
}
