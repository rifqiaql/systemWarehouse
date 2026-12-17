<?php

namespace App\Policies;

use App\Models\GoodsReceipt;
use App\Models\User;

class GoodsReceiptPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isKetua() || $user->isProcurement();
    }

    public function view(User $user, GoodsReceipt $goodsReceipt): bool
    {
        return $user->isAdmin() || $user->isKetua() || $user->isProcurement();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isProcurement();
    }

    public function update(User $user, GoodsReceipt $goodsReceipt): bool
    {
        return false;
    }

    public function delete(User $user, GoodsReceipt $goodsReceipt): bool
    {
        return false;
    }
}
