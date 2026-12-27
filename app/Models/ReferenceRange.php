<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\ReferenceRangeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $lab_test_component_id
 * @property string $gender
 * @property int|null $age_min_months
 * @property int|null $age_max_months
 * @property string|null $low
 * @property string|null $high
 * @property string|null $critical_low
 * @property string|null $critical_high
 * @property string|null $text_range
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'lab_test_component_id',
    'gender',
    'age_min_months',
    'age_max_months',
    'low',
    'high',
    'critical_low',
    'critical_high',
    'text_range',
])]
class ReferenceRange extends Model
{
    /** @use HasFactory<ReferenceRangeFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Genders a reference range can target, with "any" acting as fallback.
     *
     * @var array<int, string>
     */
    public const array GENDERS = ['any', 'male', 'female'];

    /**
     * Oldest age accepted for an age band, in months (130 years).
     */
    public const int MAX_AGE_MONTHS = 1560;

    /**
     * Most reference ranges a single component may define.
     */
    public const int MAX_PER_COMPONENT = 50;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'age_min_months' => 'integer',
            'age_max_months' => 'integer',
            'low' => 'decimal:4',
            'high' => 'decimal:4',
            'critical_low' => 'decimal:4',
            'critical_high' => 'decimal:4',
        ];
    }

    /**
     * @return BelongsTo<LabTestComponent, $this>
     */
    public function labTestComponent(): BelongsTo
    {
        return $this->belongsTo(LabTestComponent::class);
    }
}
