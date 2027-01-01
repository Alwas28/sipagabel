<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->managesRoles($user);
    }

    public function create(User $user): bool
    {
        return $this->managesRoles($user);
    }

    public function update(User $user, Role $role): bool
    {
        return $this->managesRoles($user) && ! $role->is_admin;
    }

    /**
     * Built-in roles and roles still assigned to an account cannot be deleted.
     */
    public function delete(User $user, Role $role): bool
    {
        return $this->managesRoles($user)
            && ! $role->is_admin
            && ! $role->is_default
            && ! $role->users()->exists();
    }

    private function managesRoles(User $user): bool
    {
        return $user->isAdmin() && $user->isApproved();
    }
}
