<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role !== null;
    }

    public function view(User $user, Order $order): bool
    {
        return $user->role !== null && Order::query()->visibleTo($user)->whereKey($order->id)->exists();
    }

    public function update(User $user, Order $order): bool
    {
        return $this->view($user, $order);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
