<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tenancy_id', 'rules_json', 'generated_clause', 'file_path', 'start_date', 'end_date', 'status'])]
class LeaseAgreement extends Model
{
    use HasFactory;

    /**
     * Get the tenancy covered by the agreement.
     *
     * @return BelongsTo<Tenancy, $this>
     */
    public function tenancy(): BelongsTo
    {
        return $this->belongsTo(Tenancy::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rules_json' => 'array',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }
}
