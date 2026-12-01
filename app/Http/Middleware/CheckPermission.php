<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (!$user || !$user->status || $user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'الحساب غير نشط',
            ], 403);
        }

        foreach ($permissions as $permission) {
            if ($user->can($permission)) {
                return $next($request);
            }
        }

        return response()->json([
            'success' => false,
            'message' => 'ليس لديك إذن تنفيذ هذه العملية',
        ], 403);
    }
}
