<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * GET /notifications
     * يجلب إشعارات المستخدم الحالي (مقروءة + غير مقروءة).
     *
     * Query params:
     *   - unread_only=1   → غير المقروءة فقط
     *   - type=string     → فلترة حسب النوع (fuel_transaction_completed, low_balance_alert, ...)
     *   - limit=integer   → الحد الأقصى (default 50, max 100)
     */
    public function index(Request $request)
    {
        $limit      = min((int) $request->query('limit', 50), 100);
        $unreadOnly = filter_var($request->query('unread_only', false), FILTER_VALIDATE_BOOLEAN);
        $typeFilter = $request->query('type');

        $query = $request->user()->notifications()->latest();

        if ($unreadOnly) {
            $query->whereNull('read_at');
        }

        if ($typeFilter) {
            $query->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(data, '$.type')) = ?", [$typeFilter]);
        }

        $notifications = $query->limit($limit)->get()->map(function ($n) {
            return [
                'id'         => $n->id,
                'type'       => $n->type,
                'data'       => is_array($n->data) ? $n->data : json_decode((string) $n->data, true),
                'read_at'    => $n->read_at?->toIso8601String(),
                'created_at' => $n->created_at?->toIso8601String(),
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => [
                'unread_count'  => $request->user()->unreadNotifications()->count(),
                'notifications' => $notifications,
            ],
        ]);
    }

    /**
     * PATCH /notifications/{id}/read
     * يُعلّم إشعاراً واحداً كمقروء.
     */
    public function markRead(Request $request, string $id)
    {
        $notification = $request->user()
            ->notifications()
            ->where('id', $id)
            ->firstOrFail();

        $notification->markAsRead();

        return response()->json(['success' => true, 'message' => 'تم تعليم الإشعار كمقروء']);
    }

    /**
     * POST /notifications/read-all
     * يُعلّم جميع الإشعارات غير المقروءة كمقروءة.
     */
    public function markAllRead(Request $request)
    {
        $count = $request->user()->unreadNotifications()->count();
        $request->user()->unreadNotifications->markAsRead();

        return response()->json([
            'success' => true,
            'message' => "تم تعليم {$count} إشعار كمقروء",
            'marked'  => $count,
        ]);
    }

    /**
     * DELETE /notifications/{id}
     * حذف إشعار واحد.
     */
    public function destroy(Request $request, string $id)
    {
        $notification = $request->user()
            ->notifications()
            ->where('id', $id)
            ->firstOrFail();

        $notification->delete();

        return response()->json(['success' => true, 'message' => 'تم حذف الإشعار']);
    }

    /**
     * DELETE /notifications
     * حذف جميع الإشعارات المقروءة.
     */
    public function destroyRead(Request $request)
    {
        $count = $request->user()->readNotifications()->count();
        $request->user()->readNotifications()->delete();

        return response()->json([
            'success' => true,
            'message' => "تم حذف {$count} إشعار مقروء",
            'deleted' => $count,
        ]);
    }

    /**
     * POST /auth/revoke-tokens
     * (بقيت هنا حفاظاً على التوافق مع routes/api.php القديم)
     */
    public function revokeTokens(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم إلغاء جميع رموز الدخول النشطة',
        ]);
    }
}
