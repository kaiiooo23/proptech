<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tenancy_id', 'created_by', 'period_month', 'room_fee', 'utility_fee', 'due_date', 'status', 'paid_at', 'payment_method'])]
class Invoice extends Model
{
    use HasFactory;

    /**
     * Get the tenancy that owns the invoice.
     *
     * @return BelongsTo<Tenancy, $this>
     */
    public function tenancy(): BelongsTo
    {
        return $this->belongsTo(Tenancy::class);
    }

    /**
     * Get payments recorded for the invoice.
     *
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Get the owner who created the invoice.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Return the generated invoice total as an integer.
     *
     * @return Attribute<int|null, never>
     */
    protected function totalAmount(): Attribute
    {
        return Attribute::get(fn (mixed $value): int => $value !== null
            ? (int) $value
            : (int) ($this->room_fee ?? 0) + (int) ($this->utility_fee ?? 0));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_month' => 'date',
            'due_date' => 'date',
            'paid_at' => 'datetime',
        ];
    }
}
