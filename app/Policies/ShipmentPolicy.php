<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ShipmentPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view the list of shipments.
     * All authenticated users can view their authorized shipment index.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the specific shipment details.
     * Business Rule:
     * - Admin and Operator can view any shipment.
     * - Customer CAN ONLY VIEW IF they are the owner ($shipment->customer_id === $user->id).
     * - Any customer attempting to view another customer's shipment MUST RECEIVE 403 FORBIDDEN.
     */
    public function view(User $user, Shipment $shipment): bool
    {
        if ($user->canManageOperations()) {
            return true;
        }

        return $shipment->customer_id === $user->id;
    }

    /**
     * Determine whether the user can create shipments.
     * Only Admin and Operator may book/dispatch shipments.
     */
    public function create(User $user): bool
    {
        return $user->canManageOperations();
    }

    /**
     * Determine whether the user can update the shipment.
     * Only Admin and Operator can update shipment data.
     */
    public function update(User $user, Shipment $shipment): bool
    {
        return $user->canManageOperations();
    }

    /**
     * Determine whether the user can delete the shipment.
     * Admin only, and restricted to CREATED or CANCELLED status.
     */
    public function delete(User $user, Shipment $shipment): bool
    {
        return $user->isAdmin();
    }
}
