<?php

namespace App\Policies;

use App\Enums\PickupStatus;
use App\Models\Pickup;
use App\Models\User;

class PickupPolicy
{
    public function view(User $user, Pickup $pickup): bool
    {
        if ($user->isAdmin() || $user->isCssdStaff()) {
            return true;
        }

        return $user->unit_id !== null && $user->unit_id === $pickup->unit_id;
    }

    public function create(User $user): bool
    {
        return $user->isCssdStaff() || $user->isAdmin();
    }

    public function confirm(User $user, Pickup $pickup): bool
    {
        if ($pickup->status !== PickupStatus::PendingConfirmation) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isNakes() && $user->unit_id !== null && $user->unit_id === $pickup->unit_id;
    }
}
