<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    /**
     * Every authenticated user may open the list; the query itself is scoped with Shipment::forUser().
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Admin/Operator: any shipment. Customer: only shipments they own (otherwise HTTP 403).
     */
    public function view(User $user, Shipment $shipment): bool
    {
        if ($user->canManageOperations()) {
            return true;
        }

        return $shipment->customer_id === $user->id;
    }

    /** Only Admin and Operator may book shipments. */
    public function create(User $user): bool
    {
        return $user->canManageOperations();
    }

    /**
     * Admin and Operator may edit, record tracking events and raise exceptions,
     * but only while the shipment is still active (DELIVERED / CANCELLED are locked).
     */
    public function update(User $user, Shipment $shipment): bool
    {
        return $user->canManageOperations() && ! $shipment->current_status->isTerminal();
    }

    /** Cancelling follows the same permission as editing (service additionally enforces CREATED/BOOKED). */
    public function cancel(User $user, Shipment $shipment): bool
    {
        return $this->update($user, $shipment);
    }

    /**
     * Exceptions may also be raised on a delivered shipment (e.g. damage found at delivery),
     * so this ability only blocks cancelled shipments.
     */
    public function manageExceptions(User $user, Shipment $shipment): bool
    {
        return $user->canManageOperations() && $shipment->current_status !== \App\Enums\ShipmentStatus::CANCELLED;
    }

    /** Only administrators delete (service restricts to CREATED / CANCELLED, soft delete). */
    public function delete(User $user, Shipment $shipment): bool
    {
        return $user->isAdmin();
    }
}
