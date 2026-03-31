<?php

namespace App\Policies;

use App\Models\ProjectDetail;
use App\Models\User;

class ProjectDetailPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ProjectDetail $projectDetail): bool
    {
        if ($user->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN)) {
            return true;
        }

        return $projectDetail->project->users()->whereKey($user->id)->exists();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ProjectDetail $projectDetail): bool
    {
        return $user->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ProjectDetail $projectDetail): bool
    {
        return $user->hasRole(User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, ProjectDetail $projectDetail): bool
    {
        return $user->hasRole(User::ROLE_SUPER_ADMIN);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, ProjectDetail $projectDetail): bool
    {
        return $user->hasRole(User::ROLE_SUPER_ADMIN);
    }
}
