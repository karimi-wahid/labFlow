<?php

namespace App\Models;

use App\Enums\SampleType;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\LabTestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $test_category_id
 * @property string $code
 * @property string $name
 * @property SampleType $sample_type
 * @property string|null $method
 * @property int $price_minor
 * @property int|null $turnaround_hours
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'test_category_id',
    'code',
    'name',
    'sample_type',
    'method',
    'price_minor',
    'turnaround_hours',
    'is_active',
    'sort_order',
])]
class LabTest extends Model
{
    /** @use HasFactory<LabTestFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sample_type' => SampleType::class,
            'price_minor' => 'integer',
            'turnaround_hours' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<TestCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(TestCategory::class, 'test_category_id');
    }

    /**
     * @return HasMany<LabTestComponent, $this>
     */
    public function components(): HasMany
    {
        return $this->hasMany(LabTestComponent::class);
    }
}
