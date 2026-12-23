<?php

namespace App\Models;

use App\Exceptions\Domain\AuditLogImmutableException;
use App\Models\Builders\AuditLogBuilder;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int|null $user_id
 * @property string $event
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property string|null $description
 * @property array<string, mixed> $properties
 * @property string|null $ip
 * @property Carbon|null $created_at
 */
#[Fillable([
    'user_id',
    'event',
    'subject_type',
    'subject_id',
    'description',
    'properties',
    'ip',
])]
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Audit entries are append-only and carry only a creation timestamp.
     */
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(function (AuditLog $auditLog): void {
            throw AuditLogImmutableException::cannotUpdate($auditLog);
        });

        static::deleting(function (AuditLog $auditLog): void {
            throw AuditLogImmutableException::cannotDelete($auditLog);
        });
    }

    /**
     * @param  Builder  $query
     */
    public function newEloquentBuilder($query): AuditLogBuilder
    {
        return new AuditLogBuilder($query);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'subject_id' => 'integer',
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
