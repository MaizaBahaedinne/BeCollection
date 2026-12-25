<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\StockLevel;
use App\Models\User;

class StockLevelPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role !== null;
    }

    public function update(User $user, StockLevel $level): bool
    {
        return $user->role === Role::Admin
            || ($user->role === Role::Manager && $user->store_id === $level->store_id);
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
