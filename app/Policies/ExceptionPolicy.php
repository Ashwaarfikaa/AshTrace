<?php

namespace App\Policies;

use App\Models\ShipmentException;
use App\Models\User;

class ExceptionPolicy
{
    /** Customers may read exceptions of their own shipments only. */
    public function view(User $user, ShipmentException $exception): bool
    {
        return $user->canManageOperations() || $exception->shipment->customer_id === $user->id;
    }

    /** Operators and administrators manage exceptions. */
    public function update(User $user, ShipmentException $exception): bool
    {
        return $user->canManageOperations();
    }
}
