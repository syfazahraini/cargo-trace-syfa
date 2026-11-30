<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $filter = in_array($request->query('filter'), ['unread', 'read'], true) ? $request->query('filter') : 'all';

        $query = $request->user()->userNotifications()->with(['shipment', 'shipmentRequest.customer', 'shipmentRequest.operator', 'shipmentRequest.shipment'])->latest('id');

        if ($filter === 'unread') {
            $query->whereNull('read_at');
        } elseif ($filter === 'read') {
            $query->whereNotNull('read_at');
        }

        return view('notifications.index', [
            'notifications' => $query->paginate(15)->withQueryString(),
            'filter' => $filter,
            'unreadCount' => $request->user()->userNotifications()->whereNull('read_at')->count(),
        ]);
    }

    public function read(Request $request, UserNotification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        if (! $notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        if ($notification->shipment_id) {
            return redirect()->route('shipments.show', $notification->shipment_id);
        }

        // Only internal paths are followed (never an external URL).
        return $notification->link && str_starts_with($notification->link, '/') && ! str_starts_with($notification->link, '//')
            ? redirect($notification->link)
            : back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->userNotifications()->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('status', __('All notifications marked as read.'));
    }
}
