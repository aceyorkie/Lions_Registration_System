<?php

namespace App\Http\Controllers\Portal;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Participant;
use App\Models\PortalNotification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NotificationController extends Controller
{
    /**
     * Return the authenticated user's database-backed notifications and unread count.
     */
    public function index(Request $request): JsonResponse
    {
        return response()->json($this->buildPayload($request->user()));
    }

    /**
     * Mark a single notification as read for the authenticated user.
     */
    public function markRead(Request $request, PortalNotification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(Response::HTTP_FORBIDDEN, 'You are not authorized to update this notification.');
        }

        if ($notification->isUnread()) {
            $notification->update(['read_at' => now()]);
        }

        return response()->json($this->buildPayload($request->user()));
    }

    /**
     * Mark all unread notifications for the authenticated user as read.
     */
    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()
            ->portalNotifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json($this->buildPayload($request->user()));
    }

    /**
     * @return array<string, mixed>
     */
    public static function payloadFor(User $user): array
    {
        $notifications = $user->portalNotifications()
            ->latest('id')
            ->limit(25)
            ->get();

        $unreadCount = $user->portalNotifications()
            ->whereNull('read_at')
            ->count();

        $pendingPaymentsCount = $user->isAdmin()
            ? Participant::query()->where('payment_status', PaymentStatus::Pending->value)->count()
            : 0;

        return [
            'notifications' => $notifications->map(
                fn (PortalNotification $notification): array => $notification->toPortalArray()
            )->values()->all(),
            'unreadCount' => $unreadCount,
            'pendingPaymentsCount' => $pendingPaymentsCount,
            'endpoints' => [
                'index' => route('portal.notifications.index'),
                'markAllRead' => route('portal.notifications.mark-all-read'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(User $user): array
    {
        return self::payloadFor($user);
    }
}
