<?php

namespace App\Policies;

use App\Models\Item;
use App\Models\User;

class ItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isKetua() || $user->isProcurement() || $user->isGudang();
    }

    public function view(User $user, Item $item): bool
    {
        return $user->isAdmin() || $user->isKetua() || $user->isProcurement() || $user->isGudang();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isKetua() || $user->isProcurement();
    }

    public function update(User $user, Item $item): bool
    {
        return $user->isAdmin() || $user->isKetua() || $user->isProcurement();
    }

    public function delete(User $user, Item $item): bool
    {
        return $user->isAdmin() || $user->isKetua();
    }
}
