<?php

use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

dataset('lab settings managers', [
    'owner' => [UserRole::Owner, false],
    'manager' => [UserRole::Manager, false],
    'doctor with owner flag' => [UserRole::Doctor, true],
]);

dataset('users without lab settings permission', [
    'doctor' => [UserRole::Doctor],
    'receptionist' => [UserRole::Receptionist],
    'lab technician' => [UserRole::LabTechnician],
]);

dataset('invalid laboratory branding uploads', [
    'logo that is not an image' => ['logo', fn (): UploadedFile => UploadedFile::fake()->create('logo.pdf', 100, 'application/pdf')],
    'signature with unsupported image type' => ['signature', fn (): UploadedFile => UploadedFile::fake()->image('signature.gif')],
    'logo larger than 2 MB' => ['logo', fn (): UploadedFile => UploadedFile::fake()->image('logo.png')->size(2049)],
    'signature larger than 2 MB' => ['signature', fn (): UploadedFile => UploadedFile::fake()->image('signature.png')->size(2049)],
    'logo wider than the maximum dimension' => ['logo', fn (): UploadedFile => UploadedFile::fake()->image('logo.png', 2001, 100)],
    'signature taller than the maximum dimension' => ['signature', fn (): UploadedFile => UploadedFile::fake()->image('signature.png', 100, 2001)],
]);

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function laboratoryProfilePayload(array $overrides = []): array
{
    return [
        'name' => 'Kabul Diagnostics Laboratory',
        'phone' => '+93 70 123 4567',
        'address' => 'Shahr-e-Naw, Kabul, Afghanistan',
        'email' => 'reports@kabul-diagnostics.test',
        'report_footer' => 'Thank you for choosing Kabul Diagnostics Laboratory.',
        'pathologist_name' => 'Dr. Ahmad Wali',
        'pathologist_title' => 'Consultant Pathologist',
        ...$overrides,
    ];
}

function laboratoryProfileOwner(): User
{
    return User::factory()->role(UserRole::Owner)->create();
}

/**
 * @return array<string, string>
 */
function laboratoryBrandingPaths(Tenant $tenant): array
{
    return [
        'logo_path' => "laboratory-branding/{$tenant->id}/old-logo.png",
        'signature_path' => "laboratory-branding/{$tenant->id}/old-signature.png",
    ];
}

test('permitted roles can view laboratory settings', function (UserRole $role, bool $isOwner) {
    Storage::fake('public');

    $user = User::factory()->create(['role' => $role, 'is_owner' => $isOwner]);
    $tenant = $user->tenant;
    $tenant->update([
        'phone' => '+93 70 111 2222',
        'address' => 'Kabul, Afghanistan',
        'email' => 'info@lab.test',
        'logo_path' => 'branding/logo.png',
        'report_footer' => 'Report footer text',
        'pathologist_name' => 'Dr. Pathologist',
        'pathologist_title' => 'Consultant Pathologist',
        'signature_path' => 'branding/signature.png',
    ]);

    $this->actingAs($user)
        ->get(route('lab.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/lab')
            ->where('laboratory.name', $tenant->name)
            ->where('laboratory.phone', '+93 70 111 2222')
            ->where('laboratory.address', 'Kabul, Afghanistan')
            ->where('laboratory.email', 'info@lab.test')
            ->where('laboratory.logo_url', Storage::disk('public')->url('branding/logo.png'))
            ->where('laboratory.report_footer', 'Report footer text')
            ->where('laboratory.pathologist_name', 'Dr. Pathologist')
            ->where('laboratory.pathologist_title', 'Consultant Pathologist')
            ->where('laboratory.signature_url', Storage::disk('public')->url('branding/signature.png'))
        );
})->with('lab settings managers');

test('permitted roles can update laboratory settings', function (UserRole $role, bool $isOwner) {
    $user = User::factory()->create(['role' => $role, 'is_owner' => $isOwner]);
    $tenant = $user->tenant;

    $this->actingAs($user)
        ->patch(route('lab.update'), laboratoryProfilePayload())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('lab.edit'));

    $tenant->refresh();

    expect($tenant->name)->toBe('Kabul Diagnostics Laboratory')
        ->and($tenant->phone)->toBe('+93 70 123 4567')
        ->and($tenant->address)->toBe('Shahr-e-Naw, Kabul, Afghanistan')
        ->and($tenant->email)->toBe('reports@kabul-diagnostics.test')
        ->and($tenant->report_footer)->toBe('Thank you for choosing Kabul Diagnostics Laboratory.')
        ->and($tenant->pathologist_name)->toBe('Dr. Ahmad Wali')
        ->and($tenant->pathologist_title)->toBe('Consultant Pathologist');
})->with('lab settings managers');

test('roles without lab settings permission cannot view or update laboratory settings', function (UserRole $role) {
    $user = User::factory()->role($role)->create();
    $tenant = $user->tenant;
    $originalName = $tenant->name;

    $this->actingAs($user)
        ->get(route('lab.edit'))
        ->assertForbidden();

    $this->actingAs($user)
        ->patch(route('lab.update'), laboratoryProfilePayload())
        ->assertForbidden();

    expect($tenant->fresh()->name)->toBe($originalName);
})->with('users without lab settings permission');

test('platform administrators cannot view or update laboratory settings', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this->actingAs($admin)
        ->get(route('lab.edit'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->patch(route('lab.update'), laboratoryProfilePayload())
        ->assertForbidden();
});

test('guests are redirected to login from laboratory settings', function () {
    $this->get(route('lab.edit'))->assertRedirect(route('login'));

    $this->patch(route('lab.update'), laboratoryProfilePayload())
        ->assertRedirect(route('login'));
});

test('laboratory profile update ignores protected tenant fields and leaves other laboratories unchanged', function () {
    $user = laboratoryProfileOwner();
    $tenant = $user->tenant;
    $originalPlanId = $tenant->plan_id;
    $other = Tenant::factory()->create([
        'name' => 'Herat Laboratory',
        'phone' => '+93 70 999 9999',
    ]);

    $this->actingAs($user)
        ->patch(route('lab.update'), [
            ...laboratoryProfilePayload(),
            'slug' => 'hijacked-slug',
            'status' => TenantStatus::Suspended->value,
            'plan_id' => $other->plan_id,
            'timezone' => 'UTC',
            'currency' => 'USD',
            'settings' => ['arbitrary' => true],
            'plan_started_at' => now()->subYear()->toDateTimeString(),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('lab.edit'));

    $tenant->refresh();

    expect($tenant->name)->toBe('Kabul Diagnostics Laboratory')
        ->and($tenant->phone)->toBe('+93 70 123 4567')
        ->and($tenant->address)->toBe('Shahr-e-Naw, Kabul, Afghanistan')
        ->and($tenant->email)->toBe('reports@kabul-diagnostics.test')
        ->and($tenant->report_footer)->toBe('Thank you for choosing Kabul Diagnostics Laboratory.')
        ->and($tenant->pathologist_name)->toBe('Dr. Ahmad Wali')
        ->and($tenant->pathologist_title)->toBe('Consultant Pathologist')
        ->and($tenant->slug)->not->toBe('hijacked-slug')
        ->and($tenant->status)->toBe(TenantStatus::Active)
        ->and($tenant->plan_id)->toBe($originalPlanId)
        ->and($tenant->timezone)->toBe('Asia/Kabul')
        ->and($tenant->currency)->toBe('AFN')
        ->and($tenant->settings)->toBe([]);

    $other->refresh();

    expect($other->name)->toBe('Herat Laboratory')
        ->and($other->phone)->toBe('+93 70 999 9999');
});

test('partial laboratory profile updates leave omitted fields untouched', function () {
    $user = laboratoryProfileOwner();
    $tenant = $user->tenant;
    $tenant->update([
        'phone' => '+93 70 000 0000',
        'address' => 'Original address',
        'email' => 'original@lab.test',
        'report_footer' => 'Original footer',
        'pathologist_name' => 'Dr. Original',
        'pathologist_title' => 'Original title',
    ]);

    $this->actingAs($user)
        ->patch(route('lab.update'), ['name' => 'Renamed Laboratory'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('lab.edit'));

    $tenant->refresh();

    expect($tenant->name)->toBe('Renamed Laboratory')
        ->and($tenant->phone)->toBe('+93 70 000 0000')
        ->and($tenant->address)->toBe('Original address')
        ->and($tenant->email)->toBe('original@lab.test')
        ->and($tenant->report_footer)->toBe('Original footer')
        ->and($tenant->pathologist_name)->toBe('Dr. Original')
        ->and($tenant->pathologist_title)->toBe('Original title');
});

test('laboratory profile fields are validated', function () {
    $user = laboratoryProfileOwner();
    $tenant = $user->tenant;
    $originalName = $tenant->name;

    $response = $this->actingAs($user)
        ->from(route('lab.edit'))
        ->patch(route('lab.update'), [
            'name' => '',
            'phone' => str_repeat('1', 256),
            'address' => ['not', 'a', 'string'],
            'email' => 'not-an-email',
            'report_footer' => ['not', 'a', 'string'],
            'pathologist_name' => str_repeat('a', 256),
            'pathologist_title' => str_repeat('b', 256),
        ]);

    $response
        ->assertSessionHasErrors([
            'name',
            'phone',
            'address',
            'email',
            'report_footer',
            'pathologist_name',
            'pathologist_title',
        ])
        ->assertRedirect(route('lab.edit'));

    expect($tenant->fresh()->name)->toBe($originalName);
});

test('logo and signature uploads are stored on the public disk and replace old files', function () {
    Storage::fake('public');

    $user = laboratoryProfileOwner();
    $tenant = $user->tenant;
    $oldPaths = laboratoryBrandingPaths($tenant);
    Storage::disk('public')->put($oldPaths['logo_path'], 'old logo');
    Storage::disk('public')->put($oldPaths['signature_path'], 'old signature');
    $tenant->update($oldPaths);

    $logo = UploadedFile::fake()->image('logo.png', 240, 120)->size(300);
    $signature = UploadedFile::fake()->image('signature.jpg', 320, 100)->size(200);

    $this->actingAs($user)
        ->patch(route('lab.update'), [
            ...laboratoryProfilePayload(),
            'logo' => $logo,
            'signature' => $signature,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('lab.edit'));

    $tenant->refresh();

    expect($tenant->logo_path)->not->toBeNull()
        ->and($tenant->logo_path)->not->toBe($oldPaths['logo_path'])
        ->and($tenant->logo_path)->toStartWith("laboratory-branding/{$tenant->id}/")
        ->and($tenant->signature_path)->not->toBeNull()
        ->and($tenant->signature_path)->not->toBe($oldPaths['signature_path'])
        ->and($tenant->signature_path)->toStartWith("laboratory-branding/{$tenant->id}/");

    Storage::disk('public')->assertExists([$tenant->logo_path, $tenant->signature_path]);
    Storage::disk('public')->assertMissing([$oldPaths['logo_path'], $oldPaths['signature_path']]);

    $this->actingAs($user)
        ->get(route('lab.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('laboratory.logo_url', Storage::disk('public')->url($tenant->logo_path))
            ->where('laboratory.signature_url', Storage::disk('public')->url($tenant->signature_path))
        );
});

test('replacing one branding upload keeps the other file', function () {
    Storage::fake('public');

    $user = laboratoryProfileOwner();
    $tenant = $user->tenant;
    $oldPaths = laboratoryBrandingPaths($tenant);
    Storage::disk('public')->put($oldPaths['logo_path'], 'old logo');
    Storage::disk('public')->put($oldPaths['signature_path'], 'old signature');
    $tenant->update($oldPaths);

    $this->actingAs($user)
        ->patch(route('lab.update'), [
            'name' => $tenant->name,
            'logo' => UploadedFile::fake()->image('new-logo.png')->size(100),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('lab.edit'));

    $tenant->refresh();

    expect($tenant->logo_path)->not->toBe($oldPaths['logo_path'])
        ->and($tenant->signature_path)->toBe($oldPaths['signature_path']);

    Storage::disk('public')->assertExists([$tenant->logo_path, $oldPaths['signature_path']]);
    Storage::disk('public')->assertMissing($oldPaths['logo_path']);
});

test('invalid branding uploads are rejected and existing files are kept', function (string $field, Closure $file) {
    Storage::fake('public');

    $user = laboratoryProfileOwner();
    $tenant = $user->tenant;
    $oldPaths = laboratoryBrandingPaths($tenant);
    Storage::disk('public')->put($oldPaths['logo_path'], 'old logo');
    Storage::disk('public')->put($oldPaths['signature_path'], 'old signature');
    $tenant->update($oldPaths);

    $response = $this->actingAs($user)
        ->from(route('lab.edit'))
        ->patch(route('lab.update'), [
            'name' => $tenant->name,
            $field => $file(),
        ]);

    $response
        ->assertSessionHasErrors($field)
        ->assertRedirect(route('lab.edit'));

    $tenant->refresh();

    expect($tenant->logo_path)->toBe($oldPaths['logo_path'])
        ->and($tenant->signature_path)->toBe($oldPaths['signature_path']);

    Storage::disk('public')->assertExists([$oldPaths['logo_path'], $oldPaths['signature_path']]);
    expect(Storage::disk('public')->allFiles("laboratory-branding/{$tenant->id}"))
        ->toEqualCanonicalizing([$oldPaths['logo_path'], $oldPaths['signature_path']]);
})->with('invalid laboratory branding uploads');

test('laboratory profile updates are audited with old and new values', function () {
    $user = laboratoryProfileOwner();
    $tenant = $user->tenant;
    $tenant->update(['name' => 'Before Laboratory', 'report_footer' => 'Old footer']);

    $this->actingAs($user)
        ->patch(route('lab.update'), [
            'name' => 'After Laboratory',
            'report_footer' => 'New footer',
        ])
        ->assertSessionHasNoErrors();

    $log = TenantContext::run(
        $tenant,
        fn () => AuditLog::query()->where('event', 'laboratory.profile.updated')->sole(),
    );

    expect($log->subject_type)->toBe('tenant')
        ->and($log->subject_id)->toBe($tenant->id)
        ->and($log->user_id)->toBe($user->id)
        ->and($log->properties['old'])->toMatchArray([
            'name' => 'Before Laboratory',
            'report_footer' => 'Old footer',
        ])
        ->and($log->properties['new'])->toMatchArray([
            'name' => 'After Laboratory',
            'report_footer' => 'New footer',
        ]);
});

test('branding images at the maximum dimension are accepted', function () {
    Storage::fake('public');

    $user = laboratoryProfileOwner();

    $this->actingAs($user)
        ->patch(route('lab.update'), [
            'name' => $user->tenant->name,
            'logo' => UploadedFile::fake()->image('logo.png', 2000, 2000),
        ])
        ->assertSessionHasNoErrors();

    expect($user->tenant->fresh()->logo_path)->not->toBeNull();
});

test('the current logo and signature can be removed', function () {
    Storage::fake('public');

    $user = laboratoryProfileOwner();
    $tenant = $user->tenant;
    $oldPaths = laboratoryBrandingPaths($tenant);
    Storage::disk('public')->put($oldPaths['logo_path'], 'old logo');
    Storage::disk('public')->put($oldPaths['signature_path'], 'old signature');
    $tenant->update($oldPaths);

    $this->actingAs($user)
        ->patch(route('lab.update'), [
            'name' => $tenant->name,
            'remove_logo' => '1',
            'remove_signature' => '1',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('lab.edit'));

    $tenant->refresh();

    expect($tenant->logo_path)->toBeNull()
        ->and($tenant->signature_path)->toBeNull();

    Storage::disk('public')->assertMissing([$oldPaths['logo_path'], $oldPaths['signature_path']]);
});

test('a new upload takes precedence over removing the same image', function () {
    Storage::fake('public');

    $user = laboratoryProfileOwner();
    $tenant = $user->tenant;
    $oldPaths = laboratoryBrandingPaths($tenant);
    Storage::disk('public')->put($oldPaths['logo_path'], 'old logo');
    $tenant->update(['logo_path' => $oldPaths['logo_path']]);

    $this->actingAs($user)
        ->patch(route('lab.update'), [
            'name' => $tenant->name,
            'logo' => UploadedFile::fake()->image('new-logo.png'),
            'remove_logo' => '1',
        ])
        ->assertSessionHasNoErrors();

    $tenant->refresh();

    expect($tenant->logo_path)->not->toBeNull()
        ->and($tenant->logo_path)->not->toBe($oldPaths['logo_path']);

    Storage::disk('public')->assertExists($tenant->logo_path);
    Storage::disk('public')->assertMissing($oldPaths['logo_path']);
});

test('remove flags must be booleans', function () {
    $user = laboratoryProfileOwner();

    $this->actingAs($user)
        ->from(route('lab.edit'))
        ->patch(route('lab.update'), [
            'name' => $user->tenant->name,
            'remove_logo' => 'yes please',
            'remove_signature' => ['not', 'a', 'boolean'],
        ])
        ->assertSessionHasErrors(['remove_logo', 'remove_signature']);
});
