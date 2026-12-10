<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isKetua();
    }

    public function view(User $user, Project $project): bool
    {
        return $user->isAdmin() || $user->isKetua();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isKetua();
    }

    public function update(User $user, Project $project): bool
    {
        return $user->isAdmin() || $user->isKetua();
    }

    public function delete(User $user, Project $project): bool
    {
        return $user->isAdmin() || $user->isKetua();
    }
}
