<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $page = $request->user()->userNotifications()->latest('id')->paginate(20);

        return response()->json([
            'data' => $page->items(),
            'unread' => $request->user()->userNotifications()->whereNull('read_at')->count(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function read(Request $request, UserNotification $notification): JsonResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403, 'This action is unauthorized.');
        $notification->update(['read_at' => now()]);

        return response()->json(['message' => 'Marked as read.']);
    }
}
