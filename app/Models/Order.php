<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\BelongsToTenant;
use App\Support\Patients\PatientAge;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property string $order_number
 * @property int $patient_id
 * @property int|null $patient_age_months
 * @property string|null $patient_gender
 * @property int|null $doctor_id
 * @property OrderStatus $status
 * @property string $priority
 * @property string|null $clinical_notes
 * @property int|null $created_by
 * @property Carbon|null $completed_at
 * @property Carbon|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'order_number',
    'patient_id',
    'patient_age_months',
    'patient_gender',
    'doctor_id',
    'status',
    'priority',
    'clinical_notes',
    'created_by',
    'completed_at',
    'cancelled_at',
    'cancellation_reason',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Snapshot the patient's age in months and gender when the order is created.
     */
    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            if ($order->patient_age_months !== null && $order->patient_gender !== null) {
                return;
            }

            $patient = $order->relationLoaded('patient')
                ? $order->getRelation('patient')
                : Patient::query()->find($order->patient_id);

            if (! $patient instanceof Patient) {
                return;
            }

            $order->patient_age_months ??= PatientAge::months($patient, $order->created_at ?? now());
            $order->patient_gender ??= $patient->gender;
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'patient_age_months' => 'integer',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * The patient's age on the order date, formatted for reports.
     */
    public function patientAgeLabel(): ?string
    {
        return PatientAge::formatMonths($this->patient_age_months);
    }

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasOne<Invoice, $this>
     */
    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<Sample, $this>
     */
    public function samples(): HasMany
    {
        return $this->hasMany(Sample::class);
    }
}
