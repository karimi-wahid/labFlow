<?php

use App\Actions\Catalog\CreateTestCategory;
use App\Actions\Catalog\UpdateTestCategory;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\LabTest;
use App\Models\Tenant;
use App\Models\TestCategory;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

dataset('catalog managers', [
    'owner' => [UserRole::Owner, false],
    'manager' => [UserRole::Manager, false],
    'lab technician' => [UserRole::LabTechnician, false],
    'doctor with owner flag' => [UserRole::Doctor, true],
]);

dataset('users without catalog permission', [
    'doctor' => [UserRole::Doctor],
    'receptionist' => [UserRole::Receptionist],
]);

function catalogTestUser(UserRole $role, bool $isOwner = false): User
{
    return User::factory()->create([
        'role' => $role,
        'is_owner' => $isOwner,
    ]);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function catalogTestCategory(Tenant $tenant, array $attributes = []): TestCategory
{
    return TenantContext::run($tenant, fn () => TestCategory::factory()->create($attributes));
}

test('category index lists the tenant categories ordered by sort order and name with test counts', function () {
    $user = catalogTestUser(UserRole::Manager);
    $tenant = $user->tenant;
    $otherTenant = Tenant::factory()->create();

    $inactive = catalogTestCategory($tenant, [
        'name' => 'Quality Control',
        'sort_order' => 40,
        'is_active' => false,
    ]);
    $biochemistry = catalogTestCategory($tenant, [
        'name' => 'Biochemistry',
        'sort_order' => 20,
    ]);
    $hematology = catalogTestCategory($tenant, [
        'name' => 'Hematology',
        'sort_order' => 10,
    ]);
    $serology = catalogTestCategory($tenant, [
        'name' => 'Serology',
        'sort_order' => 10,
    ]);
    catalogTestCategory($otherTenant, [
        'name' => 'Histopathology',
        'sort_order' => 0,
    ]);

    TenantContext::run($tenant, function () use ($hematology, $biochemistry): void {
        LabTest::factory()->count(2)->create(['test_category_id' => $hematology->id]);
        LabTest::factory()->create(['test_category_id' => $biochemistry->id]);
    });

    $this->actingAs($user)
        ->get(route('catalog.categories.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('catalog/categories/index')
            ->has('categories', 4)
            ->where('categories.0', [
                'id' => $hematology->id,
                'name' => 'Hematology',
                'sort_order' => 10,
                'is_active' => true,
                'tests_count' => 2,
            ])
            ->where('categories.1', [
                'id' => $serology->id,
                'name' => 'Serology',
                'sort_order' => 10,
                'is_active' => true,
                'tests_count' => 0,
            ])
            ->where('categories.2', [
                'id' => $biochemistry->id,
                'name' => 'Biochemistry',
                'sort_order' => 20,
                'is_active' => true,
                'tests_count' => 1,
            ])
            ->where('categories.3', [
                'id' => $inactive->id,
                'name' => 'Quality Control',
                'sort_order' => 40,
                'is_active' => false,
                'tests_count' => 0,
            ])
        );
});

test('permitted roles can access and manage categories', function (UserRole $role, bool $isOwner) {
    $user = catalogTestUser($role, $isOwner);
    $category = catalogTestCategory($user->tenant, [
        'name' => 'Hematology',
        'sort_order' => 5,
    ]);

    $this->actingAs($user)
        ->get(route('catalog.categories.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('catalog/categories/index')
            ->has('categories', 1)
            ->where('categories.0.id', $category->id)
        );

    $this->actingAs($user)
        ->get(route('catalog.categories.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('catalog/categories/create')
        );

    $this->actingAs($user)
        ->get(route('catalog.categories.edit', $category))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('catalog/categories/edit')
            ->where('category.id', $category->id)
            ->where('category.name', 'Hematology')
            ->where('category.sort_order', 5)
            ->where('category.is_active', true)
            ->where('category.tests_count', 0)
        );

    $this->actingAs($user)
        ->post(route('catalog.categories.store'), ['name' => 'Biochemistry'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.categories.index'));

    $created = TenantContext::run(
        $user->tenant,
        fn () => TestCategory::query()->where('name', 'Biochemistry')->sole(),
    );

    $this->actingAs($user)
        ->put(route('catalog.categories.update', $created), [
            'name' => 'Clinical Biochemistry',
            'sort_order' => 8,
            'is_active' => false,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.categories.index'));

    $updated = TenantContext::run($user->tenant, fn () => $created->fresh());

    expect($updated->name)->toBe('Clinical Biochemistry')
        ->and($updated->sort_order)->toBe(8)
        ->and($updated->is_active)->toBeFalse();

    $this->actingAs($user)
        ->delete(route('catalog.categories.destroy', $updated))
        ->assertRedirect(route('catalog.categories.index'));

    expect(TenantContext::run($user->tenant, fn () => $created->fresh()))->toBeNull();
})->with('catalog managers');

test('category creation applies default sort order and active status', function () {
    $user = catalogTestUser(UserRole::Manager);

    $this->actingAs($user)
        ->post(route('catalog.categories.store'), ['name' => 'Hematology'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.categories.index'))
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'success',
            'message' => 'Category created.',
        ]);

    $category = TenantContext::run($user->tenant, fn () => TestCategory::query()->sole());

    expect($category->name)->toBe('Hematology')
        ->and($category->tenant_id)->toBe($user->tenant_id)
        ->and($category->sort_order)->toBe(0)
        ->and($category->is_active)->toBeTrue();
});

test('category creation stores explicit fields and ignores protected attributes', function () {
    $user = catalogTestUser(UserRole::LabTechnician);
    $otherTenant = Tenant::factory()->create();

    $this->actingAs($user)
        ->post(route('catalog.categories.store'), [
            'name' => 'Send-out Tests',
            'sort_order' => 25,
            'is_active' => false,
            'tenant_id' => $otherTenant->id,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.categories.index'));

    $category = TenantContext::run($user->tenant, fn () => TestCategory::query()->sole());

    expect($category->tenant_id)->toBe($user->tenant_id)
        ->and($category->name)->toBe('Send-out Tests')
        ->and($category->sort_order)->toBe(25)
        ->and($category->is_active)->toBeFalse();
});

test('category update leaves omitted fields unchanged', function () {
    $user = catalogTestUser(UserRole::Owner);
    $category = catalogTestCategory($user->tenant, [
        'name' => 'Hematology',
        'sort_order' => 12,
        'is_active' => false,
    ]);

    $this->actingAs($user)
        ->put(route('catalog.categories.update', $category), ['name' => 'Haematology'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.categories.index'))
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'success',
            'message' => 'Category updated.',
        ]);

    $updated = TenantContext::run($user->tenant, fn () => $category->fresh());

    expect($updated->name)->toBe('Haematology')
        ->and($updated->sort_order)->toBe(12)
        ->and($updated->is_active)->toBeFalse();
});

test('category validation rejects invalid fields on create and update', function () {
    $user = catalogTestUser(UserRole::Manager);
    $category = catalogTestCategory($user->tenant, [
        'name' => 'Hematology',
        'sort_order' => 10,
        'is_active' => true,
    ]);

    $invalidPayloads = [
        'missing name' => [[], ['name']],
        'name too long' => [['name' => str_repeat('a', 256)], ['name']],
        'non-string name' => [['name' => ['Hematology']], ['name']],
        'negative sort order' => [['name' => 'Serology', 'sort_order' => -1], ['sort_order']],
        'sort order too large' => [['name' => 'Serology', 'sort_order' => 65_536], ['sort_order']],
        'non-integer sort order' => [['name' => 'Serology', 'sort_order' => 'first'], ['sort_order']],
        'invalid active flag' => [['name' => 'Serology', 'is_active' => 'maybe'], ['is_active']],
    ];

    foreach ($invalidPayloads as [$payload, $errors]) {
        $this->actingAs($user)
            ->from(route('catalog.categories.create'))
            ->post(route('catalog.categories.store'), $payload)
            ->assertSessionHasErrors($errors)
            ->assertRedirect(route('catalog.categories.create'));

        $this->actingAs($user)
            ->from(route('catalog.categories.edit', $category))
            ->put(route('catalog.categories.update', $category), $payload)
            ->assertSessionHasErrors($errors)
            ->assertRedirect(route('catalog.categories.edit', $category));
    }

    TenantContext::run($user->tenant, function () use ($category): void {
        $unchanged = TestCategory::query()->findOrFail($category->id);

        expect(TestCategory::query()->count())->toBe(1)
            ->and($unchanged->name)->toBe('Hematology')
            ->and($unchanged->sort_order)->toBe(10)
            ->and($unchanged->is_active)->toBeTrue();
    });
});

test('category names are unique per tenant case-insensitively', function () {
    $user = catalogTestUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = catalogTestCategory($tenant, ['name' => 'Hematology']);
    $biochemistry = catalogTestCategory($tenant, ['name' => 'Biochemistry']);
    $otherUser = catalogTestUser(UserRole::Manager);
    catalogTestCategory($otherUser->tenant, ['name' => 'Serology']);

    $this->actingAs($user)
        ->from(route('catalog.categories.create'))
        ->post(route('catalog.categories.store'), ['name' => 'HEMATOLOGY'])
        ->assertSessionHasErrors(['name' => 'The category name has already been taken.'])
        ->assertRedirect(route('catalog.categories.create'));

    $this->actingAs($user)
        ->from(route('catalog.categories.edit', $category))
        ->put(route('catalog.categories.update', $category), ['name' => 'BIOCHEMISTRY'])
        ->assertSessionHasErrors(['name' => 'The category name has already been taken.'])
        ->assertRedirect(route('catalog.categories.edit', $category));

    $this->actingAs($user)
        ->put(route('catalog.categories.update', $category), ['name' => 'HEMATOLOGY'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.categories.index'));

    TenantContext::run($tenant, function () use ($category, $biochemistry): void {
        expect(TestCategory::query()->count())->toBe(2)
            ->and($category->fresh()->name)->toBe('HEMATOLOGY')
            ->and($biochemistry->fresh()->name)->toBe('Biochemistry');
    });

    $this->actingAs($otherUser)
        ->post(route('catalog.categories.store'), ['name' => 'HEMATOLOGY'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.categories.index'));

    TenantContext::run($otherUser->tenant, function (): void {
        expect(TestCategory::query()->count())->toBe(2)
            ->and(TestCategory::query()->where('name', 'HEMATOLOGY')->exists())->toBeTrue();
    });
});

test('a category without tests can be deleted', function () {
    $user = catalogTestUser(UserRole::Manager);
    $category = catalogTestCategory($user->tenant, ['name' => 'Hematology']);
    $sibling = catalogTestCategory($user->tenant, ['name' => 'Biochemistry']);

    $this->actingAs($user)
        ->delete(route('catalog.categories.destroy', $category))
        ->assertRedirect(route('catalog.categories.index'))
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'success',
            'message' => 'Category deleted.',
        ]);

    TenantContext::run($user->tenant, function () use ($category, $sibling): void {
        expect(TestCategory::query()->whereKey($category->id)->exists())->toBeFalse()
            ->and(TestCategory::query()->whereKey($sibling->id)->exists())->toBeTrue();
    });
});

test('a category with tests cannot be deleted and shows a clear message', function () {
    $user = catalogTestUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = catalogTestCategory($tenant, ['name' => 'Hematology']);
    $test = TenantContext::run(
        $tenant,
        fn () => LabTest::factory()->create(['test_category_id' => $category->id]),
    );
    $message = 'The "Hematology" category cannot be deleted because it still contains tests. Move or delete those tests first.';

    $this->actingAs($user)
        ->from(route('catalog.categories.index'))
        ->delete(route('catalog.categories.destroy', $category))
        ->assertRedirect(route('catalog.categories.index'))
        ->assertSessionHasErrors(['category' => $message])
        ->assertSessionMissing('inertia.flash_data.toast');

    TenantContext::run($tenant, function () use ($category, $test): void {
        expect(TestCategory::query()->whereKey($category->id)->exists())->toBeTrue()
            ->and(LabTest::query()->whereKey($test->id)->exists())->toBeTrue()
            ->and(AuditLog::query()->where('event', 'catalog.category.deleted')->exists())->toBeFalse();
    });
});

test('tenants cannot list, open, update or delete another tenants categories', function () {
    $user = catalogTestUser(UserRole::Manager);
    $ownCategory = catalogTestCategory($user->tenant, ['name' => 'Hematology']);
    $otherUser = catalogTestUser(UserRole::Manager);
    $otherCategory = catalogTestCategory($otherUser->tenant, ['name' => 'Biochemistry']);

    $this->actingAs($user)
        ->get(route('catalog.categories.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('categories', 1)
            ->where('categories.0.id', $ownCategory->id)
            ->where('categories.0.name', 'Hematology')
        );

    $this->actingAs($user)
        ->get(route('catalog.categories.edit', $otherCategory))
        ->assertNotFound();

    $this->actingAs($user)
        ->put(route('catalog.categories.update', $otherCategory), ['name' => 'Hijacked'])
        ->assertNotFound();

    $this->actingAs($user)
        ->delete(route('catalog.categories.destroy', $otherCategory))
        ->assertNotFound();

    TenantContext::run($otherUser->tenant, function () use ($otherCategory): void {
        expect(TestCategory::query()->findOrFail($otherCategory->id)->name)->toBe('Biochemistry');
    });
});

test('roles without catalog permission cannot access category routes', function (UserRole $role) {
    $user = catalogTestUser($role);
    $tenant = $user->tenant;
    $category = catalogTestCategory($tenant, ['name' => 'Hematology']);

    $this->actingAs($user)
        ->get(route('catalog.categories.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('catalog.categories.create'))
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('catalog.categories.store'), ['name' => 'Biochemistry'])
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('catalog.categories.edit', $category))
        ->assertForbidden();

    $this->actingAs($user)
        ->put(route('catalog.categories.update', $category), [
            'name' => 'Hijacked',
            'sort_order' => 2,
            'is_active' => false,
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('catalog.categories.destroy', $category))
        ->assertForbidden();

    TenantContext::run($tenant, function () use ($category): void {
        $unchanged = TestCategory::query()->findOrFail($category->id);

        expect(TestCategory::query()->count())->toBe(1)
            ->and($unchanged->name)->toBe('Hematology')
            ->and($unchanged->sort_order)->toBe(0)
            ->and($unchanged->is_active)->toBeTrue();
    });
})->with('users without catalog permission');

test('platform administrators are forbidden from category routes', function () {
    $admin = User::factory()->platformAdmin()->create();
    $tenant = Tenant::factory()->create();
    $category = catalogTestCategory($tenant, ['name' => 'Hematology']);

    $this->actingAs($admin)
        ->get(route('catalog.categories.index'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('catalog.categories.create'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('catalog.categories.store'), ['name' => 'Biochemistry'])
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('catalog.categories.edit', $category))
        ->assertForbidden();

    $this->actingAs($admin)
        ->put(route('catalog.categories.update', $category), ['name' => 'Hijacked'])
        ->assertForbidden();

    $this->actingAs($admin)
        ->delete(route('catalog.categories.destroy', $category))
        ->assertForbidden();

    $this->assertDatabaseCount('test_categories', 1);
    $this->assertDatabaseHas('test_categories', [
        'id' => $category->id,
        'name' => 'Hematology',
    ]);
});

test('guests are redirected to login from category routes', function () {
    $tenant = Tenant::factory()->create();
    $category = catalogTestCategory($tenant, ['name' => 'Hematology']);

    $this->get(route('catalog.categories.index'))->assertRedirect(route('login'));
    $this->get(route('catalog.categories.create'))->assertRedirect(route('login'));
    $this->post(route('catalog.categories.store'), ['name' => 'Biochemistry'])
        ->assertRedirect(route('login'));
    $this->get(route('catalog.categories.edit', $category))->assertRedirect(route('login'));
    $this->put(route('catalog.categories.update', $category), ['name' => 'Hijacked'])
        ->assertRedirect(route('login'));
    $this->delete(route('catalog.categories.destroy', $category))->assertRedirect(route('login'));

    $this->assertDatabaseCount('test_categories', 1);
    $this->assertDatabaseHas('test_categories', [
        'id' => $category->id,
        'name' => 'Hematology',
    ]);
});

test('a blank sort order uses the default on create and keeps the current value on update', function () {
    $user = catalogTestUser(UserRole::Manager);
    $existing = catalogTestCategory($user->tenant, ['name' => 'Hematology', 'sort_order' => 7]);

    $this->actingAs($user)
        ->post(route('catalog.categories.store'), ['name' => 'Serology', 'sort_order' => ''])
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->put(route('catalog.categories.update', $existing), ['name' => 'Hematology', 'sort_order' => ''])
        ->assertSessionHasNoErrors();

    TenantContext::run($user->tenant, function () use ($existing): void {
        expect(TestCategory::query()->where('name', 'Serology')->sole()->sort_order)->toBe(0)
            ->and($existing->fresh()->sort_order)->toBe(7);
    });
});

test('validation messages name the category field', function () {
    $user = catalogTestUser(UserRole::Manager);

    $this->actingAs($user)
        ->post(route('catalog.categories.store'), ['name' => ''])
        ->assertSessionHasErrors(['name' => 'The category name field is required.']);
});

test('a duplicate name that slips past validation becomes a validation error', function (Closure $write) {
    $user = catalogTestUser(UserRole::Manager);
    $tenant = $user->tenant;
    catalogTestCategory($tenant, ['name' => 'Hematology']);
    $other = catalogTestCategory($tenant, ['name' => 'Serology']);

    $this->actingAs($user);

    try {
        TenantContext::run($tenant, fn () => $write($other));
        $this->fail('Expected a validation error.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toBe(['name' => ['The category name has already been taken.']]);
    }

    TenantContext::run($tenant, function () use ($other): void {
        expect(TestCategory::query()->count())->toBe(2)
            ->and($other->fresh()->name)->toBe('Serology')
            ->and(AuditLog::query()->count())->toBe(0);
    });
})->with([
    'create' => [fn (TestCategory $other) => app(CreateTestCategory::class)->handle(['name' => 'Hematology'])],
    'update' => [fn (TestCategory $other) => app(UpdateTestCategory::class)->handle($other, ['name' => 'Hematology'])],
]);

test('category changes are recorded in the audit trail', function () {
    $user = catalogTestUser(UserRole::Manager);
    $tenant = $user->tenant;

    $this->actingAs($user)
        ->post(route('catalog.categories.store'), ['name' => 'Hematology', 'sort_order' => 3]);

    $category = TenantContext::run($tenant, fn () => TestCategory::query()->sole());

    $this->actingAs($user)
        ->put(route('catalog.categories.update', $category), ['name' => 'Haematology']);

    $this->actingAs($user)
        ->delete(route('catalog.categories.destroy', $category));

    $logs = TenantContext::run($tenant, fn () => AuditLog::query()->orderBy('id')->get());

    expect($logs->pluck('event')->all())->toBe([
        'catalog.category.created',
        'catalog.category.updated',
        'catalog.category.deleted',
    ])
        ->and($logs->every(fn (AuditLog $log): bool => $log->user_id === $user->id
            && $log->subject_type === 'test_category'
            && $log->subject_id === $category->id))->toBeTrue()
        ->and($logs[0]->properties)->toBe(['name' => 'Hematology', 'sort_order' => 3, 'is_active' => true])
        ->and($logs[1]->properties)->toBe(['old' => ['name' => 'Hematology'], 'new' => ['name' => 'Haematology']])
        ->and($logs[2]->properties)->toBe(['name' => 'Haematology', 'sort_order' => 3, 'is_active' => true]);
});
