<?php

namespace App\Policies;

use App\Enums\ItemBatchStatus;
use App\Models\ItemBatch;
use App\Models\User;

class ItemBatchPolicy
{
    public function view(User $user, ItemBatch $batch): bool
    {
        if ($user->isAdmin() || $user->isCssdStaff()) {
            return true;
        }

        return $user->unit_id !== null && $user->unit_id === $batch->origin_unit_id;
    }

    public function markInUse(User $user, ItemBatch $batch): bool
    {
        if ($batch->status !== ItemBatchStatus::InUnit->value) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isNakes() && $user->unit_id !== null && $user->unit_id === $batch->origin_unit_id;
    }

    public function transition(User $user, ItemBatch $batch): bool
    {
        return $user->isAdmin() || $user->isCssdStaff();
    }

    public function override(User $user, ItemBatch $batch): bool
    {
        return $user->isAdmin();
    }
}
