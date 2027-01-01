<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Institution;
use App\Models\User;

/**
 * Anyone with the permission may add institutions; tidying up the shared list is left to admins.
 */
class InstitutionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::ManageInstitutions);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::ManageInstitutions);
    }

    public function update(User $user, Institution $institution): bool
    {
        return $this->curates($user);
    }

    public function merge(User $user, Institution $institution): bool
    {
        return $this->curates($user);
    }

    public function delete(User $user, Institution $institution): bool
    {
        return $this->curates($user) && ! $institution->questionnaires()->exists();
    }

    private function curates(User $user): bool
    {
        return $user->isAdmin() && $user->isApproved();
    }
}
