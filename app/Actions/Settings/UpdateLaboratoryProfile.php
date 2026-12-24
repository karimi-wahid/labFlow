<?php

namespace App\Actions\Settings;

use App\Models\Tenant;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class UpdateLaboratoryProfile
{
    private const string BRANDING_DIRECTORY = 'laboratory-branding';

    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * Update the laboratory profile and replace branding uploads on the public disk.
     *
     * New uploads are stored before the database transaction and removed again if
     * anything fails; replaced or removed files are deleted only after the commit
     * succeeds. A new upload takes precedence over a removal request.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(
        Tenant $tenant,
        array $attributes,
        ?UploadedFile $logo = null,
        ?UploadedFile $signature = null,
        bool $removeLogo = false,
        bool $removeSignature = false,
    ): Tenant {
        $disk = Storage::disk('public');
        $directory = sprintf('%s/%d', self::BRANDING_DIRECTORY, $tenant->id);
        $storedPaths = [];
        $oldPaths = [];

        try {
            $updates = $attributes;

            if ($logo !== null) {
                $logoPath = $disk->putFile($directory, $logo);

                if ($logoPath === false) {
                    throw new RuntimeException('Unable to store the laboratory logo.');
                }

                $storedPaths[] = $logoPath;
                $updates['logo_path'] = $logoPath;
            } elseif ($removeLogo) {
                $updates['logo_path'] = null;
            }

            if ($signature !== null) {
                $signaturePath = $disk->putFile($directory, $signature);

                if ($signaturePath === false) {
                    throw new RuntimeException('Unable to store the pathologist signature.');
                }

                $storedPaths[] = $signaturePath;
                $updates['signature_path'] = $signaturePath;
            } elseif ($removeSignature) {
                $updates['signature_path'] = null;
            }

            $updatedTenant = DB::transaction(function () use ($tenant, $updates, &$oldPaths): Tenant {
                $lockedTenant = Tenant::query()->lockForUpdate()->findOrFail($tenant->id);

                if (array_key_exists('logo_path', $updates) && $lockedTenant->logo_path !== null) {
                    $oldPaths[] = $lockedTenant->logo_path;
                }

                if (array_key_exists('signature_path', $updates) && $lockedTenant->signature_path !== null) {
                    $oldPaths[] = $lockedTenant->signature_path;
                }

                $lockedTenant->fill($updates);
                $lockedTenant->save();

                $this->auditLogger->logChanges(
                    'laboratory.profile.updated',
                    $lockedTenant,
                    'Laboratory profile updated.',
                );

                return $lockedTenant;
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                $disk->delete($path);
            }

            throw $exception;
        }

        foreach ($oldPaths as $oldPath) {
            if (! in_array($oldPath, $storedPaths, true)) {
                $disk->delete($oldPath);
            }
        }

        return $updatedTenant;
    }
}
