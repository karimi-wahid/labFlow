<?php

namespace App\Support\Reports;

use App\Exceptions\Tenancy\TenantNotResolvedException;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use finfo;
use Illuminate\Support\Facades\Storage;

final readonly class ReportBranding
{
    public function __construct(
        public int $tenantId,
        public string $name,
        public ?string $phone,
        public ?string $address,
        public ?string $email,
        public ?string $logoPath,
        public ?string $reportFooter,
        public ?string $pathologistName,
        public ?string $pathologistTitle,
        public ?string $signaturePath,
    ) {}

    public static function fromTenant(Tenant $tenant): self
    {
        return new self(
            tenantId: $tenant->id,
            name: $tenant->name,
            phone: $tenant->phone,
            address: $tenant->address,
            email: $tenant->email,
            logoPath: self::blankToNull($tenant->logo_path),
            reportFooter: $tenant->report_footer,
            pathologistName: $tenant->pathologist_name,
            pathologistTitle: $tenant->pathologist_title,
            signaturePath: self::blankToNull($tenant->signature_path),
        );
    }

    public static function forActiveTenant(): self
    {
        $tenant = app(TenantContext::class)->tenant();

        if ($tenant === null) {
            throw TenantNotResolvedException::forModel(new Tenant);
        }

        return self::fromTenant($tenant);
    }

    /**
     * Public URL of the logo, for browser pages such as the settings screen.
     */
    public function logoUrl(): ?string
    {
        return self::publicUrl($this->logoPath);
    }

    /**
     * Public URL of the signature, for browser pages such as the settings screen.
     */
    public function signatureUrl(): ?string
    {
        return self::publicUrl($this->signaturePath);
    }

    /**
     * The logo embedded as a data URI, so report templates render without
     * network access in both the browser and a PDF engine.
     */
    public function logoDataUri(): ?string
    {
        return self::dataUri($this->logoPath);
    }

    /**
     * The signature embedded as a data URI, so report templates render without
     * network access in both the browser and a PDF engine.
     */
    public function signatureDataUri(): ?string
    {
        return self::dataUri($this->signaturePath);
    }

    private static function blankToNull(?string $path): ?string
    {
        return $path === null || $path === '' ? null : $path;
    }

    private static function publicUrl(?string $path): ?string
    {
        return $path === null ? null : Storage::disk('public')->url($path);
    }

    /**
     * Read an image from the public disk as a data URI; missing or non-image files yield null.
     *
     * The type comes from the file contents, not its extension.
     */
    private static function dataUri(?string $path): ?string
    {
        $disk = Storage::disk('public');

        if ($path === null || ! $disk->exists($path)) {
            return null;
        }

        $contents = $disk->get($path);

        if ($contents === null) {
            return null;
        }

        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->buffer($contents);

        if (! is_string($mimeType) || ! str_starts_with($mimeType, 'image/')) {
            return null;
        }

        return sprintf('data:%s;base64,%s', $mimeType, base64_encode($contents));
    }
}
