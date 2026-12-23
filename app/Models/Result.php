<?php

namespace App\Models;

use App\Enums\AbnormalFlag;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\ResultFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $order_item_id
 * @property int $lab_test_component_id
 * @property string|null $value
 * @property string|null $numeric_value
 * @property AbnormalFlag|null $abnormal_flag
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'order_item_id',
    'lab_test_component_id',
    'value',
    'numeric_value',
    'abnormal_flag',
    'notes',
])]
class Result extends Model
{
    /** @use HasFactory<ResultFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'numeric_value' => 'decimal:4',
            'abnormal_flag' => AbnormalFlag::class,
        ];
    }

    /**
     * @return BelongsTo<OrderItem, $this>
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /**
     * @return BelongsTo<LabTestComponent, $this>
     */
    public function labTestComponent(): BelongsTo
    {
        return $this->belongsTo(LabTestComponent::class);
    }
}
