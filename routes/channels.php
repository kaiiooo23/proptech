<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function (User $user, int $id): bool {
    return $user->id === $id;
});

Broadcast::channel('owners.{ownerId}', function (User $user, int $ownerId): bool {
    return $user->isOwner() && $user->id === $ownerId;
});

Broadcast::channel('tenants.{tenantId}', function (User $user, int $tenantId): bool {
    return $user->isTenant() && $user->id === $tenantId;
});

Broadcast::channel('owners.{ownerId}', function (User $user, int $ownerId): bool {
    return $user->isOwner() && $user->id === $ownerId;
});

Broadcast::channel('tenants.{tenantId}', function (User $user, int $tenantId): bool {
    return $user->isTenant() && $user->id === $tenantId;
});
