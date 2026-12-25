<?php

namespace App\Support\Audit;

use App\Exceptions\Tenancy\CrossTenantWriteException;
use App\Exceptions\Tenancy\TenantNotResolvedException;
use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use InvalidArgumentException;

class AuditLogger
{
    /**
     * Hidden Context key holding the client IP of the originating request.
     *
     * Set by the RecordAuditContext middleware; Laravel carries hidden context
     * into queued jobs, so a job dispatched from a request records that
     * request's IP, and console work without a request records none.
     */
    public const string CONTEXT_IP_KEY = 'audit.ip';

    public const int MAX_EVENT_LENGTH = 100;

    public const string REDACTED = '[redacted]';

    /**
     * Property keys whose values are never written to the audit trail.
     *
     * @var list<string>
     */
    public const array REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'remember_token',
        'token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    public function __construct(private readonly TenantContext $tenantContext) {}

    /**
     * Append an audit entry for the active tenant.
     *
     * @param  array<string, mixed>  $properties
     */
    public function log(
        string $event,
        ?Model $subject = null,
        ?string $description = null,
        array $properties = [],
        ?User $actor = null,
        ?string $ip = null,
    ): AuditLog {
        $event = $this->normalizeEvent($event);

        $tenantId = $this->tenantContext->tenantId();

        if ($tenantId === null) {
            throw TenantNotResolvedException::forModel(new AuditLog);
        }

        if ($subject !== null) {
            $this->ensureSubjectIsAuditable($subject, $tenantId);
        }

        return AuditLog::create([
            'user_id' => $this->resolveActor($actor, $tenantId)?->getKey(),
            'event' => $event,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'properties' => $this->redact($properties, []),
            'ip' => $ip ?? Context::getHidden(self::CONTEXT_IP_KEY),
        ]);
    }

    /**
     * Append an audit entry with the old and new values of the subject's last save.
     *
     * Call it after `save()`/`update()`. The timestamp column and hidden
     * attributes are left out or redacted; nothing is logged when the save
     * changed no audited attribute.
     *
     * @param  array<string, mixed>  $properties
     */
    public function logChanges(
        string $event,
        Model $subject,
        ?string $description = null,
        array $properties = [],
        ?User $actor = null,
        ?string $ip = null,
    ): ?AuditLog {
        $new = Arr::except($subject->getChanges(), array_filter([$subject->getUpdatedAtColumn()]));

        if ($new === []) {
            return null;
        }

        $old = Arr::only($subject->getPrevious(), array_keys($new));
        $hidden = $subject->getHidden();
        $old = $this->castAttributeValues($subject, $old);
        $new = $this->castAttributeValues($subject, $new);

        return $this->log(
            $event,
            $subject,
            $description,
            [
                ...$properties,
                'old' => $this->redact($old, $hidden),
                'new' => $this->redact($new, $hidden),
            ],
            $actor,
            $ip,
        );
    }

    /**
     * Present stored attribute values using the subject's casts so old and new
     * audit values share the same types.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function castAttributeValues(Model $subject, array $values): array
    {
        if ($values === []) {
            return [];
        }

        $model = $subject->newInstance([], exists: true);
        $model->setRawAttributes($values, sync: true);

        $cast = [];

        foreach ($values as $key => $value) {
            $cast[$key] = $subject->hasCast($key)
                ? $model->getAttribute($key)
                : $value;
        }

        return $cast;
    }

    private function normalizeEvent(string $event): string
    {
        $event = trim($event);

        if ($event === '') {
            throw new InvalidArgumentException('An audit event name is required.');
        }

        if (mb_strlen($event) > self::MAX_EVENT_LENGTH) {
            throw new InvalidArgumentException(sprintf(
                'An audit event name may not be longer than %d characters.',
                self::MAX_EVENT_LENGTH,
            ));
        }

        return $event;
    }

    /**
     * Resolve the acting user, defaulting to the authenticated user, and ensure
     * it belongs to the active tenant. Platform administrators have no tenant
     * and may act on any laboratory.
     */
    private function resolveActor(?User $actor, int $tenantId): ?User
    {
        if ($actor === null) {
            $authenticated = Auth::user();
            $actor = $authenticated instanceof User ? $authenticated : null;
        }

        if ($actor === null) {
            return null;
        }

        if ($actor->tenant_id !== null && (int) $actor->tenant_id !== $tenantId) {
            throw CrossTenantWriteException::forModel($actor::class, $tenantId, (int) $actor->tenant_id);
        }

        return $actor;
    }

    private function ensureSubjectIsAuditable(Model $subject, int $tenantId): void
    {
        if (! $subject->exists) {
            throw new InvalidArgumentException('An audit subject must be saved before it is logged.');
        }

        $subjectTenantId = $subject instanceof Tenant
            ? (int) $subject->getKey()
            : $subject->getAttribute('tenant_id');

        if ($subjectTenantId !== null && (int) $subjectTenantId !== $tenantId) {
            throw CrossTenantWriteException::forModel($subject::class, $tenantId, (int) $subjectTenantId);
        }
    }

    /**
     * Replace the values of sensitive keys, at any depth, with a marker.
     *
     * @param  array<array-key, mixed>  $values
     * @param  array<int, string>  $extraKeys
     * @return array<array-key, mixed>
     */
    private function redact(array $values, array $extraKeys): array
    {
        $sensitive = array_map(strtolower(...), [...self::REDACTED_KEYS, ...$extraKeys]);

        foreach ($values as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), $sensitive, true)) {
                $values[$key] = self::REDACTED;
            } elseif (is_array($value)) {
                $values[$key] = $this->redact($value, $extraKeys);
            }
        }

        return $values;
    }
}
