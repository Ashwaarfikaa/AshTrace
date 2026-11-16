<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->paginate(15),
        ]);
    }

    /** Mark one notification read and jump to the shipment it is about. */
    public function read(Request $request, string $id): RedirectResponse
    {
        // Scoped to the current user: marking someone else's notification returns 404.
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $shipmentId = $notification->data['shipment_id'] ?? null;

        return $shipmentId && \App\Models\Shipment::query()->forUser($request->user())->whereKey($shipmentId)->exists()
            ? redirect()->route('shipments.show', $shipmentId)
            : redirect()->route('notifications.index');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return redirect()->route('notifications.index')->with('status', 'All notifications marked as read.');
    }
}
