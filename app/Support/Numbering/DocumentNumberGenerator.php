<?php

namespace App\Support\Numbering;

use App\Enums\DocumentType;
use App\Exceptions\Tenancy\TenantNotResolvedException;
use App\Models\Tenant;
use App\Models\TenantSequence;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DocumentNumberGenerator
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    /**
     * Generate the next document number for the active tenant.
     *
     * The sequence row is incremented first, so the update itself takes the
     * exclusive row lock and no shared lock ever has to be upgraded, which
     * would deadlock concurrent callers on MySQL. A missing row is created
     * once and then incremented.
     *
     * The lock is held until the surrounding transaction commits, and a
     * rollback returns the number. Call this as late as possible in the
     * caller's transaction, just before the record is inserted.
     *
     * @throws TenantNotResolvedException
     */
    public function generate(DocumentType $documentType): string
    {
        $tenantId = $this->tenantContext->tenantId();

        if ($tenantId === null) {
            throw TenantNotResolvedException::forModel(new TenantSequence);
        }

        return DB::transaction(function () use ($tenantId, $documentType): string {
            if (! $this->increment($documentType)) {
                $this->insertMissingSequences($tenantId, [$documentType]);

                if (! $this->increment($documentType)) {
                    throw new RuntimeException(sprintf(
                        'The [%s] sequence could not be created for tenant [%d].',
                        $documentType->value,
                        $tenantId,
                    ));
                }
            }

            $nextNumber = (int) TenantSequence::query()
                ->where('key', $documentType->value)
                ->value('next_number');

            return sprintf('%s-%06d', $documentType->value, $nextNumber - 1);
        });
    }

    /**
     * Create every document sequence for a new laboratory.
     *
     * Existing sequences are left untouched. Creating the rows up front means
     * the first document of each type never races to create its sequence.
     */
    public function createSequences(Tenant $tenant): void
    {
        TenantContext::run($tenant, function () use ($tenant): void {
            $this->insertMissingSequences($tenant->id, DocumentType::cases());
        });
    }

    /**
     * Increment the sequence and report whether it exists.
     */
    private function increment(DocumentType $documentType): bool
    {
        return TenantSequence::query()
            ->where('key', $documentType->value)
            ->increment('next_number') > 0;
    }

    /**
     * @param  array<int, DocumentType>  $documentTypes
     */
    private function insertMissingSequences(int $tenantId, array $documentTypes): void
    {
        $now = now();

        TenantSequence::query()->insertOrIgnore(array_map(
            static fn (DocumentType $documentType): array => [
                'tenant_id' => $tenantId,
                'key' => $documentType->value,
                'next_number' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $documentTypes,
        ));
    }
}
