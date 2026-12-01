<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Unified Login for Super Admin, Company Admin, and Station Attendants
     */
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::with(['company', 'station'])
            ->where('username', trim($request->username))
            ->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات تسجيل الدخول غير صحيحة'
            ], 401);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'تم إيقاف هذا الحساب. يرجى مراجعة إدارة النظام'
            ], 403);
        }

        if (!password_verify($request->password, $user->password_hash)) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات تسجيل الدخول غير صحيحة'
            ], 401);
        }

        // Generate Sanctum Personal Access Token
        $token = $user->createToken('petrofleet-token', [$user->role])->plainTextToken;

        return response()->json([
            'success' => true,
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'role' => $user->role,
                'username' => $user->username,
                'full_name' => $user->full_name,
                'company_id' => $user->company_id,
                'company_name' => $user->company?->name,
                'company_balance' => $user->company?->balance,
                'billing_type' => $user->company?->billing_type,
                'station_id' => $user->station_id,
                'station_name' => $user->station?->name,
            ]
        ]);
    }

    /**
     * Get Current Authenticated User Profile
     */
    public function me(Request $request)
    {
        $user = $request->user()->load(['company', 'station']);

        return response()->json([
            'success' => true,
            'user' => $user
        ]);
    }
}
