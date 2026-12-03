<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['property_id', 'room_number', 'type', 'monthly_price', 'status'])]
class Room extends Model
{
    use HasFactory;

    /**
     * Get the property's room.
     *
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * Get the room's tenancy history.
     *
     * @return HasMany<Tenancy, $this>
     */
    public function tenancies(): HasMany
    {
        return $this->hasMany(Tenancy::class);
    }

    /**
     * Get the active tenancy, if one exists.
     */
    public function activeTenancy(): HasOne
    {
        return $this->hasOne(Tenancy::class)->where('status', 'active');
    }

    /**
     * Determine whether the room belongs to the owner's property.
     */
    public function isManagedBy(User $user): bool
    {
        return $this->property()->where('owner_id', $user->id)->exists();
    }
}
