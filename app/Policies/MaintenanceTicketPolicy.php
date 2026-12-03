<?php

namespace App\Policies;

use App\Models\MaintenanceTicket;
use App\Models\User;

class MaintenanceTicketPolicy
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
    public function view(User $user, MaintenanceTicket $maintenanceTicket): bool
    {
        return $maintenanceTicket->tenancy->isAccessibleBy($user);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isTenant() && $user->tenancies()->where('status', 'active')->exists();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, MaintenanceTicket $maintenanceTicket): bool
    {
        return $user->isOwner() && $maintenanceTicket->tenancy->room->property->isOwnedBy($user);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, MaintenanceTicket $maintenanceTicket): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, MaintenanceTicket $maintenanceTicket): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, MaintenanceTicket $maintenanceTicket): bool
    {
        return false;
    }
}
