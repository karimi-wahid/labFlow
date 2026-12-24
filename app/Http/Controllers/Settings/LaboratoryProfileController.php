<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Settings\UpdateLaboratoryProfile;
use App\Exceptions\Tenancy\TenantNotResolvedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\LaboratoryProfileUpdateRequest;
use App\Models\Tenant;
use App\Support\Reports\ReportBranding;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class LaboratoryProfileController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    /**
     * Show the laboratory profile and report branding settings page.
     */
    public function edit(): Response
    {
        $branding = ReportBranding::fromTenant($this->activeTenant());

        return Inertia::render('settings/lab', [
            'laboratory' => [
                'name' => $branding->name,
                'phone' => $branding->phone,
                'address' => $branding->address,
                'email' => $branding->email,
                'logo_url' => $branding->logoUrl(),
                'report_footer' => $branding->reportFooter,
                'pathologist_name' => $branding->pathologistName,
                'pathologist_title' => $branding->pathologistTitle,
                'signature_url' => $branding->signatureUrl(),
            ],
        ]);
    }

    /**
     * Update the active laboratory's profile and report branding.
     */
    public function update(
        LaboratoryProfileUpdateRequest $request,
        UpdateLaboratoryProfile $updateLaboratoryProfile,
    ): RedirectResponse {
        $updateLaboratoryProfile->handle(
            $this->activeTenant(),
            $request->profileAttributes(),
            $request->logo(),
            $request->signature(),
            removeLogo: $request->boolean('remove_logo'),
            removeSignature: $request->boolean('remove_signature'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Laboratory profile updated.')]);

        return to_route('lab.edit');
    }

    private function activeTenant(): Tenant
    {
        return $this->tenantContext->tenant()
            ?? throw TenantNotResolvedException::forModel(new Tenant);
    }
}
