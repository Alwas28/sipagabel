<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->managesUsers($user);
    }

    public function create(User $user): bool
    {
        return $this->managesUsers($user);
    }

    public function update(User $user, User $account): bool
    {
        return $this->managesUsers($user);
    }

    /**
     * Admins cannot approve, revoke, or change the access of their own account,
     * so at least one working admin always remains.
     */
    public function manageAccess(User $user, User $account): bool
    {
        return $this->managesUsers($user) && ! $user->is($account);
    }

    /**
     * Only accounts that are not approved and own no questionnaires can be deleted.
     */
    public function delete(User $user, User $account): bool
    {
        return $this->manageAccess($user, $account)
            && ! $account->isApproved()
            && ! $account->questionnaires()->exists();
    }

    private function managesUsers(User $user): bool
    {
        return $user->isAdmin() && $user->isApproved();
    }
}
