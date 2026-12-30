<?php

namespace App\Http\Controllers;

use App\Models\FuelTransaction;
use App\Models\PosDevice;
use App\Models\WorkerShift;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkerController extends Controller
{
    public function activeShift(Request $request)
    {
        $shift = $this->currentShift($request);

        return response()->json([
            'success' => true,
            'data' => $shift ? $this->appendShiftMeta($shift) : null,
        ]);
    }

    public function startShift(Request $request)
    {
        $user = $request->user();
        if (!$user->station_id) {
            return response()->json(['success' => false, 'message' => 'حساب العامل غير مرتبط بمحطة'], 400);
        }

        $request->validate([
            'device_code'           => 'required|string|max:100',
            'opening_cash'          => 'nullable|numeric|min:0',
            'opening_meter_reading' => 'required|numeric|min:0',
            'opening_meter_image'   => 'required|image|max:20480',
        ], [
            'opening_meter_reading.required' => 'يرجى إدخال قراءة العداد عند بداية الشيفت',
            'opening_meter_image.required'   => 'يلزم تصوير عداد بداية الشيفت لبدء العمل',
            'opening_meter_image.image'      => 'ملف صورة عداد البداية غير صالح',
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

        $openingReading = $request->filled('opening_meter_reading')
            ? round((float) $request->opening_meter_reading, 2)
            : null;

        $openingImagePath = $request->hasFile('opening_meter_image')
            ? $request->file('opening_meter_image')->store('shift_meters', 'public')
            : null;

        $prevQuery = WorkerShift::where('station_id', $user->station_id)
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
            'worker_id'              => $user->id,
            'station_id'             => $user->station_id,
            'device_id'              => $device->id,
            'previous_shift_id'      => $prevShift?->id,
            'previous_closing_meter' => $prevClosing,
            'meter_discrepancy'      => $discrepancy,
            'has_meter_discrepancy'  => $hasDiscrepancy,
            'discrepancy_note'       => $discrepancyNote,
            'started_at'             => now(),
            'opening_cash'           => $request->opening_cash ?? 0,
            'opening_meter_reading'  => $openingReading,
            'opening_meter_image'    => $openingImagePath,
            'status'                 => 'active',
            'created_at'             => now(),
        ]);

        $device->last_seen_at = now();
        $device->save();

        if ($hasDiscrepancy) {
            NotificationService::notifyShiftMeterDiscrepancy($shift, $prevClosing, $openingReading, $discrepancy);
        }

        return response()->json([
            'success' => true,
            'message' => $hasDiscrepancy
                ? 'تم بدء الشيفت — تم إرسال تنبيه للمدير بسبب فرق في قراءة العداد'
                : 'تم بدء الشيفت بنجاح',
            'discrepancy_detected' => $hasDiscrepancy,
            'data' => $this->appendShiftMeta($shift->load('device')),
        ]);
    }

    public function endShift(Request $request)
    {
        $shift = $this->currentShift($request);
        if (!$shift) {
            return response()->json(['success' => false, 'code' => 'SHIFT_NOT_ACTIVE', 'message' => 'لا يوجد شيفت نشط'], 409);
        }

        $request->validate([
            'closing_cash'          => 'nullable|numeric|min:0',
            'closing_meter_reading' => 'required|numeric|min:0',
            'closing_meter_image'   => 'required|image|max:20480',
        ], [
            'closing_meter_reading.required' => 'يرجى إدخال قراءة العداد النهائية',
            'closing_meter_image.required'   => 'يلزم تصوير العداد النهائي لإغلاق الشيفت',
            'closing_meter_image.image'      => 'ملف صورة عداد النهاية غير صالح',
        ]);

        $closingReading = $request->filled('closing_meter_reading')
            ? round((float) $request->closing_meter_reading, 2)
            : null;

        if ($closingReading !== null && $shift->opening_meter_reading !== null && $closingReading < (float) $shift->opening_meter_reading) {
            return response()->json([
                'success' => false,
                'message' => 'قراءة العداد النهائية لا يمكن أن تكون أقل من قراءة البداية (' . $shift->opening_meter_reading . ')',
            ], 422);
        }

        if ($request->hasFile('closing_meter_image')) {
            $shift->closing_meter_image = $request->file('closing_meter_image')->store('shift_meters', 'public');
        }

        $shift->ended_at = now();
        $shift->closing_cash = $request->closing_cash ?? 0;
        if ($closingReading !== null) {
            $shift->closing_meter_reading = $closingReading;
        }
        $shift->status = 'closed';
        $shift->save();

        return response()->json([
            'success' => true,
            'message' => 'تم إغلاق الشيفت بنجاح',
            'data' => $this->appendShiftMeta($shift->load('device')),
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
                'shift'        => $this->appendShiftMeta($shift),
                'transactions' => (int) ($summary->tx_count ?? 0),
                'liters'       => (float) ($summary->liters ?? 0),
                'meter_liters' => $shift->meterLiters(),
                'sales'        => (float) ($summary->total_amount ?? 0),
            ],
        ]);
    }

    private function appendShiftMeta(WorkerShift $shift): WorkerShift
    {
        $shift->setAttribute('opening_meter_image_url', $shift->openingMeterImageUrl());
        $shift->setAttribute('closing_meter_image_url', $shift->closingMeterImageUrl());
        $shift->setAttribute('meter_liters', $shift->meterLiters());

        return $shift;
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
