<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Warehouse;

class WarehousePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isKetua() || $user->isProcurement();
    }

    public function view(User $user, Warehouse $warehouse): bool
    {
        return $user->isAdmin() || $user->isKetua() || $user->isProcurement();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isKetua();
    }

    public function update(User $user, Warehouse $warehouse): bool
    {
        // Procurement can access temporary warehouse to manage stocks
        if ($user->isProcurement()) {
            return $warehouse->type === 'temporary';
        }

        return $user->isAdmin() || $user->isKetua();
    }

    public function delete(User $user, Warehouse $warehouse): bool
    {
        return $user->isAdmin() || $user->isKetua();
    }
}
