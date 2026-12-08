<?php

namespace App\Http\Middleware;

use App\Models\Driver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateDriver
{
    public function handle(Request $request, Closure $next): Response
    {
        $driver = $request->user();

        if (!($driver instanceof Driver)) {
            return response()->json([
                'success' => false,
                'message' => 'هذا المسار مخصص لحسابات السائقين',
            ], 403);
        }

        if ($driver->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'تم إيقاف حساب السائق',
            ], 403);
        }

        if (! $driver->company || $driver->company->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'شركة السائق مؤرشفة أو غير متاحة',
            ], 403);
        }

        return $next($request);
    }
}
