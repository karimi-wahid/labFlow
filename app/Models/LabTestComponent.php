<?php

namespace App\Models;

use App\Enums\InputType;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\LabTestComponentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $lab_test_id
 * @property string $name
 * @property string|null $unit
 * @property InputType $input_type
 * @property array<int, string>|null $options
 * @property string|null $normal_value
 * @property bool $is_required
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'lab_test_id',
    'name',
    'unit',
    'input_type',
    'options',
    'normal_value',
    'is_required',
    'sort_order',
])]
class LabTestComponent extends Model
{
    /** @use HasFactory<LabTestComponentFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'input_type' => InputType::class,
            'options' => 'array',
            'is_required' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<LabTest, $this>
     */
    public function labTest(): BelongsTo
    {
        return $this->belongsTo(LabTest::class);
    }

    /**
     * @return HasMany<ReferenceRange, $this>
     */
    public function referenceRanges(): HasMany
    {
        return $this->hasMany(ReferenceRange::class);
    }

    /**
     * @return HasMany<Result, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }
}
