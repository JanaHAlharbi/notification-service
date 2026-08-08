<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InAppNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * R-5.1: list a user's in-app notifications.
     */
    public function index(Request $request, string $recipient): JsonResponse
    {
        $notifications = InAppNotification::where('recipient', $recipient)
            ->orderByDesc('created_at')
            ->paginate((int) $request->query('per_page', 20));

        return response()->json($notifications);
    }

    public function markRead(InAppNotification $notification): JsonResponse
    {
        $notification->update(['read_at' => now()]);

        return response()->json(['id' => $notification->id, 'read_at' => $notification->read_at]);
    }
}
