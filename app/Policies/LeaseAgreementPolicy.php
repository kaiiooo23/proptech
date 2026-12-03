<?php

namespace App\Policies;

use App\Models\LeaseAgreement;
use App\Models\User;

class LeaseAgreementPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isOwner() || $user->isTenant();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, LeaseAgreement $leaseAgreement): bool
    {
        return $leaseAgreement->tenancy->isAccessibleBy($user);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isOwner() && $user->properties()->exists();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, LeaseAgreement $leaseAgreement): bool
    {
        return $user->isOwner() && $leaseAgreement->tenancy->room->property->isOwnedBy($user);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, LeaseAgreement $leaseAgreement): bool
    {
        return $user->isOwner() && $leaseAgreement->tenancy->room->property->isOwnedBy($user);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, LeaseAgreement $leaseAgreement): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, LeaseAgreement $leaseAgreement): bool
    {
        return false;
    }
}
