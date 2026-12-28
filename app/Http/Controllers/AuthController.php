<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\JsonResponse;
use App\Services\TotpService;

class AuthController extends Controller
{
    /**
     * Unified Login for Super Admin, Company Admin, and Station Attendants
     */
    public function login(Request $request)
    {
        $user = $this->validateLogin($request);

        return $user instanceof JsonResponse ? $user : $this->createLoginResponse($user);
    }

    public function webLogin(Request $request)
    {
        $user = $this->validateLogin($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return $this->createLoginResponse($user);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['success' => true]);
    }

    private function validateLogin(Request $request): User|JsonResponse
    {
        $request->validate([
            'username' => 'required|string|max:255',
            'password' => 'required|string|max:255',
            'mfa_code' => 'nullable|string|size:6',
        ]);

        $user = User::withTrashed()
            ->with(['company', 'station'])
            ->where('username', trim((string) $request->input('username')))
            ->first();

        if (!$user || !Hash::check((string) $request->input('password'), $user->password_hash)) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات تسجيل الدخول غير صحيحة',
            ], 401);
        }

        if ($user->trashed()) {
            return response()->json([
                'success' => false,
                'message' => 'هذا الحساب مؤرشف. يرجى مراجعة إدارة النظام',
            ], 403);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'تم إيقاف هذا الحساب. يرجى مراجعة إدارة النظام',
            ], 403);
        }

        if ($user->role === 'company_admin' && ! $user->company) {
            return response()->json([
                'success' => false,
                'message' => 'الشركة مؤرشفة أو غير متاحة',
            ], 403);
        }

        if ($user->getRoleNames()->isEmpty() && $user->getAllPermissions()->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'الحساب غير مرتبط بدور أو صلاحيات، يرجى مراجعة إدارة النظام',
            ], 403);
        }

        if ($user->mfa_enabled &&
            (!$user->mfa_secret || !TotpService::verify($user->mfa_secret, (string) $request->input('mfa_code')))) {
            return response()->json([
                'success' => false,
                'code' => 'MFA_REQUIRED',
                'message' => 'أدخل رمز المصادقة الثنائية الصحيح',
            ], 401);
        }

        return $user;
    }

    private function createLoginResponse(User $user): JsonResponse
    {
        $roles = $user->getRoleNames()->all();
        $permissions = $user->getAllPermissions()->pluck('name')->all();
        $abilities = $roles !== [] ? $roles : $permissions;
        $token = $user->createToken('petrofleet-token', $abilities)->plainTextToken;

        return response()->json([
            'success' => true,
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'role' => $roles[0] ?? null,
                'roles' => $roles,
                'permissions' => $permissions,
                'username' => $user->username,
                'full_name' => $user->full_name,
                'company_id' => $user->company_id,
                'company_name' => $user->company?->name,
                'company_balance' => $user->company?->balance,
                'billing_type' => $user->company?->billing_type,
                'station_id' => $user->station_id,
                'station_name' => $user->station?->name,
            ],
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:150',
            'phone' => 'nullable|string|max:30',
        ]);

        $user = $request->user();
        $user->full_name = trim($validated['full_name']);
        $user->phone = isset($validated['phone']) && trim($validated['phone']) !== ''
            ? trim($validated['phone'])
            : null;
        $user->syncLegacyAuthenticationColumns();
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث بيانات الحساب بنجاح',
            'user' => [
                'id' => $user->id,
                'full_name' => $user->full_name,
                'phone' => $user->phone,
                'username' => $user->username,
            ],
        ]);
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();
        if (!Hash::check((string) $request->current_password, $user->password_hash)) {
            return response()->json([
                'success' => false,
                'code' => 'INVALID_CURRENT_PASSWORD',
                'message' => 'كلمة المرور الحالية غير صحيحة',
            ], 403);
        }

        $user->password_hash = Hash::make((string) $request->password);
        $user->password = $user->password_hash;
        $user->password_changed_at = now();
        $user->syncLegacyAuthenticationColumns();
        $user->save();

        $user->tokens()->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم تغيير كلمة المرور وإلغاء الجلسات القديمة',
        ]);
    }

    public function mfaSetup(Request $request)
    {
        $user = $request->user();
        if (!$user->mfa_secret) {
            $user->mfa_secret = TotpService::generateSecret();
            $user->save();
        }

        $issuer = rawurlencode(config('app.name', 'PetroFleet'));
        $account = rawurlencode($user->username);

        return response()->json([
            'success' => true,
            'data' => [
                'secret' => $user->mfa_secret,
                'otpauth_uri' => "otpauth://totp/{$issuer}:{$account}?secret={$user->mfa_secret}&issuer={$issuer}",
                'enabled' => (bool) $user->mfa_enabled,
            ],
        ]);
    }

    public function mfaEnable(Request $request)
    {
        $request->validate(['code' => 'required|string']);

        $user = $request->user();
        if (!$user->mfa_secret || !TotpService::verify($user->mfa_secret, (string) $request->code)) {
            return response()->json([
                'success' => false,
                'code' => 'INVALID_MFA_CODE',
                'message' => 'رمز المصادقة الثنائية غير صحيح',
            ], 401);
        }

        $user->mfa_enabled = true;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'تم تفعيل المصادقة الثنائية',
        ]);
    }

    public function mfaDisable(Request $request)
    {
        $request->validate(['code' => 'required|string']);

        $user = $request->user();
        if (!$user->mfa_secret || !TotpService::verify($user->mfa_secret, (string) $request->code)) {
            return response()->json([
                'success' => false,
                'code' => 'INVALID_MFA_CODE',
                'message' => 'رمز المصادقة الثنائية غير صحيح',
            ], 401);
        }

        $user->mfa_enabled = false;
        $user->mfa_secret = null;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'تم تعطيل المصادقة الثنائية',
        ]);
    }

    /**
     * Get Current Authenticated User Profile
     */
    public function me(Request $request)
    {
        $user = $request->user()->load(['company', 'station']);
        $roles = $user->getRoleNames()->all();
        $user->setAttribute('role', $roles[0] ?? null);

        return response()->json([
            'success' => true,
            'user' => array_merge($user->toArray(), [
                'roles' => $roles,
                'permissions' => $user->getAllPermissions()->pluck('name')->all(),
                'company_name' => $user->company?->name,
                'company_balance' => $user->company?->balance,
                'billing_type' => $user->company?->billing_type,
                'station_name' => $user->station?->name,
            ]),
        ]);
    }
}
