<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppNotificationResource;
use App\Models\AppNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NotificationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $chamberId = app('current_chamber_id');

        $query = AppNotification::query()
            ->where('notifiable_type', $user::class)
            ->where('notifiable_id', $user->id)
            ->when($chamberId, fn ($q) => $q->where(function ($inner) use ($chamberId) {
                $inner->whereNull('chamber_id')->orWhere('chamber_id', $chamberId);
            }))
            ->when($request->boolean('unread_only'), fn ($q) => $q->whereNull('read_at'))
            ->orderByDesc('created_at');

        return AppNotificationResource::collection($query->paginate(30)->appends($request->query()));
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $user = $request->user();
        $chamberId = app('current_chamber_id');

        $count = AppNotification::query()
            ->where('notifiable_type', $user::class)
            ->where('notifiable_id', $user->id)
            ->whereNull('read_at')
            ->when($chamberId, fn ($q) => $q->where(function ($inner) use ($chamberId) {
                $inner->whereNull('chamber_id')->orWhere('chamber_id', $chamberId);
            }))
            ->count();

        return response()->json(['data' => ['unread_count' => $count]]);
    }

    public function markRead(Request $request, string $notificationId): JsonResponse
    {
        $notification = $this->findUserNotification($request, $notificationId);
        $notification->update(['read_at' => now()]);

        return response()->json(['data' => AppNotificationResource::make($notification)]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $user = $request->user();
        $chamberId = app('current_chamber_id');

        $updated = AppNotification::query()
            ->where('notifiable_type', $user::class)
            ->where('notifiable_id', $user->id)
            ->whereNull('read_at')
            ->when($chamberId, fn ($q) => $q->where(function ($inner) use ($chamberId) {
                $inner->whereNull('chamber_id')->orWhere('chamber_id', $chamberId);
            }))
            ->update(['read_at' => now()]);

        return response()->json(['meta' => ['marked_read' => $updated]]);
    }

    protected function findUserNotification(Request $request, string $id): AppNotification
    {
        $user = $request->user();

        return AppNotification::query()
            ->where('id', $id)
            ->where('notifiable_type', $user::class)
            ->where('notifiable_id', $user->id)
            ->firstOrFail();
    }
}