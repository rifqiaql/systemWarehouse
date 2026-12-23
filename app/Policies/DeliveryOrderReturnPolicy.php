<?php

namespace App\Policies;

use App\Models\DeliveryOrderReturn;
use App\Models\User;

class DeliveryOrderReturnPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isKetua();
    }

    public function view(User $user, DeliveryOrderReturn $deliveryOrderReturn): bool
    {
        return $user->isAdmin() || $user->isKetua();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, DeliveryOrderReturn $deliveryOrderReturn): bool
    {
        return false;
    }

    public function confirmArrival(User $user, DeliveryOrderReturn $deliveryOrderReturn): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, DeliveryOrderReturn $deliveryOrderReturn): bool
    {
        return false;
    }
}
