<?php

namespace App\Http\Middleware;

use App\Models\Company;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ScopeTenantCompany
{
    /**
     * Scope company tenant ID dynamically
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user->hasRole('company_admin')) {
            if (! $user->company_id || ! Company::whereKey($user->company_id)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'الشركة مؤرشفة أو غير متاحة',
                ], 403);
            }

            $request->merge(['tenant_company_id' => $user->company_id]);
        } elseif ($user->hasRole('super_admin')) {
            $companyId = $request->input('company_id') ?? $request->query('company_id');
            $request->merge(['tenant_company_id' => $companyId ? (int) $companyId : null]);
        }

        return $next($request);
    }
}
