<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Shipment;
use App\Models\User;
use App\Notifications\ShipmentAlert;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    /**
     * Send an in-app notification about a shipment.
     *
     * @param  string  $audience  'customer' | 'staff' | 'both'
     * @param  string  $level     info | success | warning | danger (drives the UI colour)
     */
    public function shipmentAlert(
        Shipment $shipment,
        string $kind,
        string $title,
        string $message,
        string $audience = 'both',
        string $level = 'info',
    ): void {
        $recipients = collect();

        if (in_array($audience, ['customer', 'both'], true) && $shipment->customer_id) {
            $customer = User::query()->where('is_active', true)->find($shipment->customer_id);
            if ($customer) {
                $recipients->push($customer);
            }
        }

        if (in_array($audience, ['staff', 'both'], true)) {
            $recipients = $recipients->merge(
                User::query()
                    ->where('is_active', true)
                    ->whereIn('role', [UserRole::ADMIN->value, UserRole::OPERATOR->value])
                    ->get()
            );
        }

        // The person who triggered the change already knows about it.
        $actorId = Auth::id();
        $recipients = $recipients->unique('id')->reject(fn (User $u) => $u->id === $actorId);

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new ShipmentAlert([
            'kind' => $kind,
            'title' => $title,
            'message' => $message,
            'level' => $level,
            'shipment_id' => $shipment->id,
            'shipment_number' => $shipment->shipment_number,
        ]));
    }
}
