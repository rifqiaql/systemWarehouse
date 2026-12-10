<?php

namespace App\Policies;

use App\Models\ToolAsset;
use App\Models\User;

class ToolAssetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isKetua() || $user->isProcurement();
    }

    public function view(User $user, ToolAsset $toolAsset): bool
    {
        return $user->isAdmin() || $user->isKetua() || $user->isProcurement();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isKetua() || $user->isProcurement();
    }

    public function update(User $user, ToolAsset $toolAsset): bool
    {
        return $user->isAdmin() || $user->isKetua() || $user->isProcurement();
    }

    public function delete(User $user, ToolAsset $toolAsset): bool
    {
        return $user->isAdmin() || $user->isKetua();
    }
}
