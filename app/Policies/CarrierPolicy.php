<?php

namespace App\Policies;

use App\Models\Carrier;
use App\Models\User;

class CarrierPolicy
{
    /** Master data is visible to staff only; customers have no use for it. */
    public function viewAny(User $user): bool
    {
        return $user->canManageOperations();
    }

    public function view(User $user, Carrier $model): bool
    {
        return $user->canManageOperations();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Carrier $model): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Carrier $model): bool
    {
        return $user->isAdmin();
    }
}
