<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WarehouseTransfer;

class WarehouseTransferPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isKetua() || $user->isProcurement() || $user->isGudang();
    }

    public function view(User $user, WarehouseTransfer $warehouseTransfer): bool
    {
        return $user->isAdmin() || $user->isKetua() || $user->isProcurement() || $user->isGudang();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isProcurement();
    }

    public function update(User $user, WarehouseTransfer $warehouseTransfer): bool
    {
        return $user->isAdmin() || $user->isProcurement();
    }

    public function delete(User $user, WarehouseTransfer $warehouseTransfer): bool
    {
        return $user->isAdmin();
    }
}
