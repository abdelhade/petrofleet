<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\FuelTransaction;
use App\Models\LedgerEntry;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function superAdmin(Request $request)
    {
        $query = $this->applyFilters(FuelTransaction::query(), $request);

        $summary = (clone $query)
            ->where('status', 'completed')
            ->selectRaw('COUNT(*) as tx_count, COALESCE(SUM(liters), 0) as liters, COALESCE(SUM(total_amount), 0) as sales')
            ->first();

        $byStation = (clone $query)
            ->where('status', 'completed')
            ->selectRaw('station_id, COALESCE(SUM(liters), 0) as liters, COALESCE(SUM(total_amount), 0) sales, COUNT(*) tx_count')
            ->groupBy('station_id')
            ->with('station')
            ->get();

        $byCompany = (clone $query)
            ->where('status', 'completed')
            ->selectRaw('company_id, COALESCE(SUM(liters), 0) as liters, COALESCE(SUM(total_amount), 0) sales, COUNT(*) tx_count')
            ->groupBy('company_id')
            ->with('company')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'transactions' => (int) ($summary->tx_count ?? 0),
                    'liters' => (float) ($summary->liters ?? 0),
                    'sales' => (float) ($summary->sales ?? 0),
                ],
                'by_station' => $byStation,
                'by_company' => $byCompany,
            ],
        ]);
    }

    public function company(Request $request)
    {
        $companyId = $request->tenant_company_id;
        if (!$companyId) {
            return response()->json(['success' => false, 'message' => 'معرّف الشركة مطلوب'], 400);
        }

        $query = $this->applyFilters(
            FuelTransaction::query()->where('company_id', $companyId),
            $request
        );

        $summary = (clone $query)
            ->where('status', 'completed')
            ->selectRaw('COUNT(*) tx_count, COALESCE(SUM(liters), 0) liters, COALESCE(SUM(total_amount), 0) sales')
            ->first();

        $byVehicle = (clone $query)
            ->where('status', 'completed')
            ->selectRaw('vehicle_id, COALESCE(SUM(liters), 0) liters, COALESCE(SUM(total_amount), 0) sales, COUNT(*) tx_count')
            ->groupBy('vehicle_id')
            ->with('vehicle')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'transactions' => (int) ($summary->tx_count ?? 0),
                    'liters' => (float) ($summary->liters ?? 0),
                    'sales' => (float) ($summary->sales ?? 0),
                ],
                'by_vehicle' => $byVehicle,
            ],
        ]);
    }

    public function station(Request $request)
    {
        $stationId = $request->user()->hasAnyRole(['attendant', 'worker', 'station_admin'])
            ? $request->user()->station_id
            : $request->input('station_id');

        if (!$stationId) {
            return response()->json(['success' => false, 'message' => 'معرّف المحطة مطلوب'], 400);
        }

        $query = $this->applyFilters(
            FuelTransaction::query()->where('station_id', (int) $stationId),
            $request
        );

        $summary = (clone $query)
            ->where('status', 'completed')
            ->selectRaw('COUNT(*) tx_count, COALESCE(SUM(liters), 0) liters, COALESCE(SUM(total_amount), 0) sales')
            ->first();

        $byWorker = (clone $query)
            ->where('status', 'completed')
            ->selectRaw('attendant_id, COALESCE(SUM(liters), 0) liters, COALESCE(SUM(total_amount), 0) sales, COUNT(*) tx_count')
            ->groupBy('attendant_id')
            ->with('attendant')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'station_id' => (int) $stationId,
                'summary' => [
                    'transactions' => (int) ($summary->tx_count ?? 0),
                    'liters' => (float) ($summary->liters ?? 0),
                    'sales' => (float) ($summary->sales ?? 0),
                ],
                'by_worker' => $byWorker,
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = FuelTransaction::query()->with(['company', 'station', 'vehicle', 'driver', 'fuelType', 'attendant']);
        $user = $request->user();

        if ($user->hasRole('company_admin') && !$user->hasRole('super_admin')) {
            $query->where('company_id', $user->company_id);
        } elseif ($user->hasAnyRole(['attendant', 'worker', 'station_admin']) && !$user->hasRole('super_admin')) {
            $query->where('station_id', $user->station_id);
        } else {
            if ($request->filled('company_id')) {
                $query->where('company_id', (int) $request->company_id);
            }
            if ($request->filled('station_id')) {
                $query->where('station_id', (int) $request->station_id);
            }
        }

        $query = $this->applyFilters($query, $request);
        $filename = 'petrofleet-transactions-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $output = fopen('php://output', 'w');
            fprintf($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'رقم المعاملة', 'التاريخ', 'الشركة', 'المحطة', 'السيارة',
                'السائق', 'العامل', 'الوقود', 'اللترات', 'السعر', 'الإجمالي',
                'الحالة', 'مؤشر خطر',
            ]);

            $query->orderByDesc('created_at')->chunk(500, function ($transactions) use ($output) {
                foreach ($transactions as $tx) {
                    fputcsv($output, [
                        $tx->transaction_code,
                        optional($tx->created_at)->format('Y-m-d H:i:s'),
                        $tx->company?->name,
                        $tx->station?->name,
                        $tx->vehicle?->plate_number,
                        $tx->driver?->name,
                        $tx->attendant?->full_name,
                        $tx->fuelType?->name,
                        $tx->liters,
                        $tx->unit_price,
                        $tx->total_amount,
                        $tx->status,
                        $tx->is_flagged ? 'نعم' : 'لا',
                    ]);
                }
            });

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function applyFilters($query, Request $request)
    {
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->to);
        }
        if ($request->filled('vehicle_id')) {
            $query->where('vehicle_id', (int) $request->vehicle_id);
        }
        if ($request->filled('driver_id')) {
            $query->where('driver_id', (int) $request->driver_id);
        }
        if ($request->filled('fuel_type_id')) {
            $query->where('fuel_type_id', (int) $request->fuel_type_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->boolean('is_flagged')) {
            $query->where('is_flagged', true);
        }

        return $query;
    }
}
