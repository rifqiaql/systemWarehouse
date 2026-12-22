<?php

namespace App\Policies;

use App\Models\DeliveryOrderOut;
use App\Models\User;

class DeliveryOrderOutPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isKetua();
    }

    public function view(User $user, DeliveryOrderOut $deliveryOrderOut): bool
    {
        return $user->isAdmin() || $user->isKetua();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, DeliveryOrderOut $deliveryOrderOut): bool
    {
        return false;
    }

    public function close(User $user, DeliveryOrderOut $deliveryOrderOut): bool
    {
        return $user->isAdmin();
    }

    public function confirmArrival(User $user, DeliveryOrderOut $deliveryOrderOut): bool
    {
        return $user->isAdmin();
    }

    public function cancel(User $user, DeliveryOrderOut $deliveryOrderOut): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, DeliveryOrderOut $deliveryOrderOut): bool
    {
        return false;
    }
}
