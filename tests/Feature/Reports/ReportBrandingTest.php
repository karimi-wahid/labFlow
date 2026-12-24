<?php

use App\Exceptions\Tenancy\TenantNotResolvedException;
use App\Models\Tenant;
use App\Support\Reports\ReportBranding;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function putBrandingImage(string $path): string
{
    $contents = UploadedFile::fake()->image(basename($path), 40, 20)->getContent();
    Storage::disk('public')->put($path, $contents);

    return 'data:image/png;base64,'.base64_encode($contents);
}

test('report branding maps the tenant profile and public disk urls', function () {
    Storage::fake('public');

    $tenant = Tenant::factory()->create([
        'name' => 'Kabul Diagnostics Laboratory',
        'phone' => '+93 70 123 4567',
        'address' => 'Shahr-e-Naw, Kabul',
        'email' => 'reports@kabul-diagnostics.test',
        'logo_path' => 'laboratory-branding/1/logo.png',
        'report_footer' => 'Thank you for choosing Kabul Diagnostics Laboratory.',
        'pathologist_name' => 'Dr. Ahmad Wali',
        'pathologist_title' => 'Consultant Pathologist',
        'signature_path' => 'laboratory-branding/1/signature.png',
    ]);

    $branding = ReportBranding::fromTenant($tenant);

    expect($branding->tenantId)->toBe($tenant->id)
        ->and($branding->name)->toBe('Kabul Diagnostics Laboratory')
        ->and($branding->phone)->toBe('+93 70 123 4567')
        ->and($branding->address)->toBe('Shahr-e-Naw, Kabul')
        ->and($branding->email)->toBe('reports@kabul-diagnostics.test')
        ->and($branding->logoUrl())->toBe(Storage::disk('public')->url('laboratory-branding/1/logo.png'))
        ->and($branding->reportFooter)->toBe('Thank you for choosing Kabul Diagnostics Laboratory.')
        ->and($branding->pathologistName)->toBe('Dr. Ahmad Wali')
        ->and($branding->pathologistTitle)->toBe('Consultant Pathologist')
        ->and($branding->signatureUrl())->toBe(Storage::disk('public')->url('laboratory-branding/1/signature.png'));
});

test('report templates render laboratory profile and branding from the active tenant', function () {
    Storage::fake('public');
    $logoDataUri = putBrandingImage('laboratory-branding/1/logo.png');
    $signatureDataUri = putBrandingImage('laboratory-branding/1/signature.png');

    $tenant = Tenant::factory()->create([
        'name' => 'Kabul Diagnostics Laboratory',
        'phone' => '+93 70 123 4567',
        'address' => 'Shahr-e-Naw, Kabul',
        'email' => 'reports@kabul-diagnostics.test',
        'logo_path' => 'laboratory-branding/1/logo.png',
        'report_footer' => 'Thank you for choosing Kabul Diagnostics Laboratory.',
        'pathologist_name' => 'Dr. Ahmad Wali',
        'pathologist_title' => 'Consultant Pathologist',
        'signature_path' => 'laboratory-branding/1/signature.png',
    ]);

    $html = TenantContext::run(
        $tenant,
        fn (): string => view('reports.layout', ['title' => 'Laboratory report'])->render(),
    );

    expect($html)
        ->toContain('<title>Laboratory report</title>')
        ->toContain('Kabul Diagnostics Laboratory')
        ->toContain('Shahr-e-Naw, Kabul')
        ->toContain('+93 70 123 4567')
        ->toContain('reports@kabul-diagnostics.test')
        ->toContain('src="'.$logoDataUri.'"')
        ->toContain('Dr. Ahmad Wali')
        ->toContain('Consultant Pathologist')
        ->toContain('src="'.$signatureDataUri.'"')
        ->toContain('Thank you for choosing Kabul Diagnostics Laboratory.');
});

test('report templates omit optional branding fields when they are not configured', function () {
    $tenant = Tenant::factory()->create([
        'name' => 'Minimal Laboratory',
        'phone' => null,
        'address' => null,
        'email' => null,
        'logo_path' => null,
        'report_footer' => null,
        'pathologist_name' => null,
        'pathologist_title' => null,
        'signature_path' => null,
    ]);

    $html = TenantContext::run(
        $tenant,
        fn (): string => view('reports.layout')->render(),
    );

    expect($html)
        ->toContain('<title>Minimal Laboratory</title>')
        ->toContain('Minimal Laboratory')
        ->not->toContain('class="report-logo"')
        ->not->toContain('class="report-signature-image"')
        ->not->toContain('class="report-footer-text"');
});

test('report templates require an active tenant context', function () {
    expect(fn () => view('reports.layout')->render())
        ->toThrow(TenantNotResolvedException::class);
});

test('report templates keep line breaks in the address and footer and escape their text', function () {
    $tenant = Tenant::factory()->create([
        'address' => "Street 4\nShahr-e-Naw\nKabul",
        'report_footer' => "Open daily\n<script>alert(1)</script>",
    ]);

    $html = TenantContext::run($tenant, fn (): string => view('reports.layout')->render());

    expect($html)
        ->toContain("Street 4<br />\nShahr-e-Naw<br />\nKabul")
        ->toContain("Open daily<br />\n&lt;script&gt;alert(1)&lt;/script&gt;")
        ->not->toContain('<script>');
});

test('report templates skip branding images that are missing or not images', function () {
    Storage::fake('public');
    Storage::disk('public')->put('laboratory-branding/1/logo.png', 'not an image');

    $tenant = Tenant::factory()->create([
        'logo_path' => 'laboratory-branding/1/logo.png',
        'signature_path' => 'laboratory-branding/1/missing.png',
    ]);

    $html = TenantContext::run($tenant, fn (): string => view('reports.layout')->render());

    expect($html)
        ->not->toContain('class="report-logo"')
        ->not->toContain('class="report-signature-image"');
});
