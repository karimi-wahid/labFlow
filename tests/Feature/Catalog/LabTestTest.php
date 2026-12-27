<?php

use App\Actions\Catalog\CreateLabTest;
use App\Actions\Catalog\UpdateLabTest;
use App\Enums\SampleType;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\LabTest;
use App\Models\OrderItem;
use App\Models\Tenant;
use App\Models\TestCategory;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

dataset('lab catalog managers', [
    'owner' => [UserRole::Owner, false],
    'manager' => [UserRole::Manager, false],
    'lab technician' => [UserRole::LabTechnician, false],
    'doctor with owner flag' => [UserRole::Doctor, true],
]);

dataset('users without lab catalog permission', [
    'doctor' => [UserRole::Doctor],
    'receptionist' => [UserRole::Receptionist],
]);

function labCatalogUser(UserRole $role, bool $isOwner = false): User
{
    return User::factory()->create([
        'role' => $role,
        'is_owner' => $isOwner,
    ]);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function labCatalogCategory(Tenant $tenant, array $attributes = []): TestCategory
{
    return TenantContext::run($tenant, fn () => TestCategory::factory()->create($attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function labCatalogTest(Tenant $tenant, TestCategory $category, array $attributes = []): LabTest
{
    return TenantContext::run($tenant, fn () => LabTest::factory()->create([
        'test_category_id' => $category->id,
        ...$attributes,
    ]));
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function labCatalogPayload(TestCategory $category, array $overrides = []): array
{
    return [
        'code' => 'CBC',
        'name' => 'Complete Blood Count',
        'test_category_id' => $category->id,
        'sample_type' => SampleType::Blood->value,
        'method' => 'Automated analyzer',
        'price' => '350.50',
        'turnaround_hours' => 24,
        'is_active' => true,
        'sort_order' => 10,
        ...$overrides,
    ];
}

test('test catalog index lists the tenant tests ordered with payload and category options', function () {
    $user = labCatalogUser(UserRole::Manager);
    $tenant = $user->tenant;
    $otherTenant = Tenant::factory()->create();

    $hematology = labCatalogCategory($tenant, [
        'name' => 'Hematology',
        'sort_order' => 10,
    ]);
    $biochemistry = labCatalogCategory($tenant, [
        'name' => 'Biochemistry',
        'sort_order' => 20,
    ]);
    $qualityControl = labCatalogCategory($tenant, [
        'name' => 'Quality Control',
        'sort_order' => 30,
        'is_active' => false,
    ]);
    $otherCategory = labCatalogCategory($otherTenant, ['name' => 'Hematology']);

    $cbc = labCatalogTest($tenant, $hematology, [
        'code' => 'CBC',
        'name' => 'Complete Blood Count',
        'sample_type' => SampleType::Blood,
        'method' => 'Automated analyzer',
        'price_minor' => 35_050,
        'turnaround_hours' => 24,
        'is_active' => true,
        'sort_order' => 1,
    ]);
    $hgb = labCatalogTest($tenant, $hematology, [
        'code' => 'HGB',
        'name' => 'Hemoglobin',
        'sort_order' => 10,
    ]);
    $bun = labCatalogTest($tenant, $biochemistry, [
        'code' => 'BUN',
        'name' => 'Blood Urea Nitrogen',
        'sort_order' => 10,
    ]);
    labCatalogTest($otherTenant, $otherCategory, [
        'code' => 'CBC',
        'name' => 'Other Tenant Test',
        'sort_order' => 0,
    ]);

    $this->actingAs($user)
        ->get(route('catalog.tests.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('catalog/tests/index')
            ->has('tests.data', 3)
            ->where('tests.data.0', [
                'id' => $cbc->id,
                'code' => 'CBC',
                'name' => 'Complete Blood Count',
                'test_category_id' => $hematology->id,
                'category_name' => 'Hematology',
                'sample_type' => 'blood',
                'sample_type_label' => 'Blood',
                'method' => 'Automated analyzer',
                'price_minor' => 35_050,
                'price' => '350.50',
                'price_formatted' => 'AFN 350.50',
                'turnaround_hours' => 24,
                'is_active' => true,
                'sort_order' => 1,
            ])
            ->where('tests.data.1.id', $bun->id)
            ->where('tests.data.2.id', $hgb->id)
            ->where('tests.total', 3)
            ->where('tests.per_page', 15)
            ->where('tests.current_page', 1)
            ->where('tests.last_page', 1)
            ->where('tests.from', 1)
            ->where('tests.to', 3)
            ->has('categories', 3)
            ->where('categories.0', [
                'id' => $hematology->id,
                'name' => 'Hematology',
                'is_active' => true,
            ])
            ->where('categories.1', [
                'id' => $biochemistry->id,
                'name' => 'Biochemistry',
                'is_active' => true,
            ])
            ->where('categories.2', [
                'id' => $qualityControl->id,
                'name' => 'Quality Control',
                'is_active' => false,
            ])
            ->where('filters', [
                'search' => '',
                'category' => '',
                'status' => '',
            ])
        );
});

test('test catalog index filters by case-insensitive search and category', function () {
    $user = labCatalogUser(UserRole::Manager);
    $tenant = $user->tenant;
    $hematology = labCatalogCategory($tenant, ['name' => 'Hematology']);
    $biochemistry = labCatalogCategory($tenant, ['name' => 'Biochemistry', 'sort_order' => 5]);

    $cbc = labCatalogTest($tenant, $hematology, [
        'code' => 'CBC',
        'name' => 'Complete Blood Count',
        'sort_order' => 2,
    ]);
    $hgb = labCatalogTest($tenant, $hematology, [
        'code' => 'HGB',
        'name' => 'Hemoglobin',
        'sort_order' => 1,
    ]);
    $fbs = labCatalogTest($tenant, $biochemistry, [
        'code' => 'FBS',
        'name' => 'Fasting Blood Sugar',
        'sort_order' => 3,
        'is_active' => false,
    ]);

    $this->actingAs($user)
        ->get(route('catalog.tests.index', ['search' => '  BLOOD  ']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tests.data', 2)
            ->where('tests.data.0.id', $cbc->id)
            ->where('tests.data.1.id', $fbs->id)
            ->where('filters.search', 'BLOOD')
        );

    $this->actingAs($user)
        ->get(route('catalog.tests.index', ['search' => 'hgb']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tests.data', 1)
            ->where('tests.data.0.id', $hgb->id)
            ->where('filters.search', 'hgb')
        );

    $this->actingAs($user)
        ->get(route('catalog.tests.index', ['category' => (string) $biochemistry->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tests.data', 1)
            ->where('tests.data.0.id', $fbs->id)
            ->where('filters.category', (string) $biochemistry->id)
        );
});

test('test catalog index ignores a malformed search', function () {
    $user = labCatalogUser(UserRole::LabTechnician);

    $this->actingAs($user)
        ->get(route('catalog.tests.index').'?search[]=blood')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('catalog/tests/index')
            ->where('filters.search', '')
        );
});

test('test catalog search treats LIKE wildcards and the escape character literally', function (string $search, string $expectedCode) {
    $user = labCatalogUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labCatalogCategory($tenant);

    labCatalogTest($tenant, $category, ['code' => 'URINE_RE', 'name' => 'Urine Routine Examination']);
    labCatalogTest($tenant, $category, ['code' => 'URINEXRE', 'name' => 'Urine Extended']);
    labCatalogTest($tenant, $category, ['code' => 'HBA1C', 'name' => 'Glycated Hemoglobin (100% panel)']);
    labCatalogTest($tenant, $category, ['code' => 'STAT', 'name' => 'Stat! Glucose']);

    $this->actingAs($user)
        ->get(route('catalog.tests.index', ['search' => $search]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tests.data', 1)
            ->where('tests.data.0.code', $expectedCode)
        );
})->with([
    'underscore' => ['urine_re', 'URINE_RE'],
    'percent sign' => ['%', 'HBA1C'],
    'escape character' => ['!', 'STAT'],
]);

test('test catalog index filters by status and combines filters', function () {
    $user = labCatalogUser(UserRole::Manager);
    $tenant = $user->tenant;
    $hematology = labCatalogCategory($tenant, ['name' => 'Hematology']);
    $biochemistry = labCatalogCategory($tenant, ['name' => 'Biochemistry']);

    $cbc = labCatalogTest($tenant, $hematology, [
        'code' => 'CBC',
        'name' => 'Complete Blood Count',
        'sort_order' => 1,
    ]);
    $hgb = labCatalogTest($tenant, $hematology, [
        'code' => 'HGB',
        'name' => 'Hemoglobin',
        'sort_order' => 2,
    ]);
    $fbs = labCatalogTest($tenant, $biochemistry, [
        'code' => 'FBS',
        'name' => 'Fasting Blood Sugar',
        'sort_order' => 3,
        'is_active' => false,
    ]);

    $this->actingAs($user)
        ->get(route('catalog.tests.index', ['status' => 'active']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tests.data', 2)
            ->where('tests.data.0.id', $cbc->id)
            ->where('tests.data.1.id', $hgb->id)
            ->where('filters.status', 'active')
        );

    $this->actingAs($user)
        ->get(route('catalog.tests.index', ['status' => 'inactive']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tests.data', 1)
            ->where('tests.data.0.id', $fbs->id)
            ->where('filters.status', 'inactive')
        );

    $this->actingAs($user)
        ->get(route('catalog.tests.index', [
            'search' => 'blood',
            'category' => (string) $hematology->id,
            'status' => 'active',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tests.data', 1)
            ->where('tests.data.0.id', $cbc->id)
            ->where('filters', [
                'search' => 'blood',
                'category' => (string) $hematology->id,
                'status' => 'active',
            ])
        );

    $this->actingAs($user)
        ->get(route('catalog.tests.index', ['status' => 'archived']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tests.data', 3)
            ->where('filters.status', '')
        );
});

test('test catalog index paginates fifteen tests per page and keeps filters in links', function () {
    $user = labCatalogUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labCatalogCategory($tenant, ['name' => 'Hematology']);

    TenantContext::run($tenant, function () use ($category): void {
        foreach (range(1, 17) as $number) {
            LabTest::factory()->create([
                'test_category_id' => $category->id,
                'code' => sprintf('T%02d', $number),
                'name' => sprintf('Test %02d', $number),
                'sort_order' => $number,
            ]);
        }
    });

    $this->actingAs($user)
        ->get(route('catalog.tests.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tests.data', 15)
            ->where('tests.data.0.code', 'T01')
            ->where('tests.data.14.code', 'T15')
            ->where('tests.total', 17)
            ->where('tests.per_page', 15)
            ->where('tests.current_page', 1)
            ->where('tests.last_page', 2)
            ->where('tests.from', 1)
            ->where('tests.to', 15)
        );

    $this->actingAs($user)
        ->get(route('catalog.tests.index', ['status' => 'active']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tests.data', 15)
            ->where('tests.data.0.code', 'T01')
            ->where('tests.data.14.code', 'T15')
            ->where('tests.total', 17)
            ->where('tests.per_page', 15)
            ->where('tests.current_page', 1)
            ->where('tests.last_page', 2)
            ->where('tests.from', 1)
            ->where('tests.to', 15)
            ->where('tests.links', function ($links): bool {
                $secondPage = collect($links)->firstWhere('label', '2');

                return is_array($secondPage)
                    && is_string($secondPage['url'])
                    && str_contains($secondPage['url'], 'page=2')
                    && str_contains($secondPage['url'], 'status=active');
            })
        );

    $this->actingAs($user)
        ->get(route('catalog.tests.index', ['page' => 2, 'status' => 'active']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tests.data', 2)
            ->where('tests.data.0.code', 'T16')
            ->where('tests.data.1.code', 'T17')
            ->where('tests.total', 17)
            ->where('tests.per_page', 15)
            ->where('tests.current_page', 2)
            ->where('tests.last_page', 2)
            ->where('tests.from', 16)
            ->where('tests.to', 17)
            ->where('filters.status', 'active')
        );
});

test('permitted roles can access and manage tests', function (UserRole $role, bool $isOwner) {
    $user = labCatalogUser($role, $isOwner);
    $tenant = $user->tenant;
    $category = labCatalogCategory($tenant, ['name' => 'Hematology']);
    $test = labCatalogTest($tenant, $category, [
        'code' => 'ESR',
        'name' => 'Erythrocyte Sedimentation Rate',
        'method' => null,
        'price_minor' => 15_000,
        'turnaround_hours' => null,
        'is_active' => true,
        'sort_order' => 4,
    ]);

    $this->actingAs($user)
        ->get(route('catalog.tests.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('catalog/tests/index')
            ->has('tests.data', 1)
            ->where('tests.data.0.id', $test->id)
        );

    $this->actingAs($user)
        ->get(route('catalog.tests.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('catalog/tests/create')
            ->has('categories', 1)
            ->where('categories.0.id', $category->id)
            ->has('sample_types', 7)
            ->where('sample_types.0', ['value' => 'blood', 'label' => 'Blood'])
        );

    $this->actingAs($user)
        ->get(route('catalog.tests.edit', $test))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('catalog/tests/edit')
            ->where('test', [
                'id' => $test->id,
                'code' => 'ESR',
                'name' => 'Erythrocyte Sedimentation Rate',
                'test_category_id' => $category->id,
                'category_name' => 'Hematology',
                'sample_type' => 'serum',
                'sample_type_label' => 'Serum',
                'method' => null,
                'price_minor' => 15_000,
                'price' => '150',
                'price_formatted' => 'AFN 150',
                'turnaround_hours' => null,
                'is_active' => true,
                'sort_order' => 4,
            ])
            ->has('categories', 1)
            ->has('sample_types', 7)
        );

    $this->actingAs($user)
        ->post(route('catalog.tests.store'), labCatalogPayload($category, [
            'code' => ' cbc ',
            'name' => 'Complete Blood Count',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.tests.index'))
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'success',
            'message' => 'Test created.',
        ]);

    $created = TenantContext::run(
        $tenant,
        fn () => LabTest::query()->where('code', 'CBC')->sole(),
    );

    expect($created->price_minor)->toBe(35_050)
        ->and($created->sample_type)->toBe(SampleType::Blood);

    $this->actingAs($user)
        ->put(route('catalog.tests.update', $created), labCatalogPayload($category, [
            'code' => 'CBC',
            'name' => 'Complete Blood Picture',
            'method' => 'Flow cytometry',
            'price' => '400.25',
            'turnaround_hours' => 48,
            'is_active' => true,
            'sort_order' => 2,
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.tests.index'))
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'success',
            'message' => 'Test updated.',
        ]);

    $updated = TenantContext::run($tenant, fn () => $created->fresh());

    expect($updated->name)->toBe('Complete Blood Picture')
        ->and($updated->method)->toBe('Flow cytometry')
        ->and($updated->price_minor)->toBe(40_025)
        ->and($updated->turnaround_hours)->toBe(48)
        ->and($updated->is_active)->toBeTrue()
        ->and($updated->sort_order)->toBe(2);

    $this->actingAs($user)
        ->patch(route('catalog.tests.deactivate', $updated))
        ->assertRedirect(route('catalog.tests.index'))
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'success',
            'message' => 'Test deactivated.',
        ]);

    expect(TenantContext::run($tenant, fn () => $updated->fresh()->is_active))->toBeFalse();

    $this->actingAs($user)
        ->patch(route('catalog.tests.activate', $updated))
        ->assertRedirect(route('catalog.tests.index'))
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'success',
            'message' => 'Test reactivated.',
        ]);

    expect(TenantContext::run($tenant, fn () => $updated->fresh()->is_active))->toBeTrue();
})->with('lab catalog managers');

test('test creation applies defaults and ignores protected attributes', function () {
    $user = labCatalogUser(UserRole::LabTechnician);
    $tenant = $user->tenant;
    $category = labCatalogCategory($tenant, ['name' => 'Hematology']);
    $otherTenant = Tenant::factory()->create();

    $this->actingAs($user)
        ->post(route('catalog.tests.store'), [
            'code' => '  cbc  ',
            'name' => 'Complete Blood Count',
            'test_category_id' => $category->id,
            'sample_type' => SampleType::Blood->value,
            'price' => '125.5',
            'tenant_id' => $otherTenant->id,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.tests.index'))
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'success',
            'message' => 'Test created.',
        ]);

    $test = TenantContext::run($tenant, fn () => LabTest::query()->sole());

    expect($test->tenant_id)->toBe($tenant->id)
        ->and($test->test_category_id)->toBe($category->id)
        ->and($test->code)->toBe('CBC')
        ->and($test->name)->toBe('Complete Blood Count')
        ->and($test->sample_type)->toBe(SampleType::Blood)
        ->and($test->method)->toBeNull()
        ->and($test->price_minor)->toBe(12_550)
        ->and($test->turnaround_hours)->toBeNull()
        ->and($test->is_active)->toBeTrue()
        ->and($test->sort_order)->toBe(0);
});

test('test update leaves omitted fields unchanged and clears blank nullable fields', function () {
    $user = labCatalogUser(UserRole::Owner);
    $tenant = $user->tenant;
    $category = labCatalogCategory($tenant, ['name' => 'Hematology']);
    $test = labCatalogTest($tenant, $category, [
        'code' => 'CBC',
        'name' => 'Complete Blood Count',
        'sample_type' => SampleType::Blood,
        'method' => 'Automated analyzer',
        'price_minor' => 35_050,
        'turnaround_hours' => 24,
        'is_active' => true,
        'sort_order' => 7,
    ]);

    $this->actingAs($user)
        ->put(route('catalog.tests.update', $test), [
            'code' => 'CBC',
            'name' => 'Complete Blood Count',
            'test_category_id' => $category->id,
            'sample_type' => SampleType::Blood->value,
            'price' => '99.99',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.tests.index'));

    $updated = TenantContext::run($tenant, fn () => $test->fresh());

    expect($updated->price_minor)->toBe(9_999)
        ->and($updated->method)->toBe('Automated analyzer')
        ->and($updated->turnaround_hours)->toBe(24)
        ->and($updated->is_active)->toBeTrue()
        ->and($updated->sort_order)->toBe(7);

    $this->actingAs($user)
        ->put(route('catalog.tests.update', $test), [
            'code' => 'CBC',
            'name' => 'Complete Blood Count',
            'test_category_id' => $category->id,
            'sample_type' => SampleType::Blood->value,
            'method' => '',
            'price' => '99.99',
            'turnaround_hours' => '',
            'sort_order' => '',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.tests.index'));

    $cleared = TenantContext::run($tenant, fn () => $test->fresh());

    expect($cleared->method)->toBeNull()
        ->and($cleared->turnaround_hours)->toBeNull()
        ->and($cleared->sort_order)->toBe(7);
});

test('test validation rejects invalid fields on create and update', function () {
    $user = labCatalogUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labCatalogCategory($tenant, ['name' => 'Hematology']);
    $otherCategory = labCatalogCategory(Tenant::factory()->create(), ['name' => 'Serology']);
    $test = labCatalogTest($tenant, $category, [
        'code' => 'CBC',
        'name' => 'Complete Blood Count',
        'method' => 'Automated analyzer',
        'price_minor' => 35_050,
        'turnaround_hours' => 24,
        'is_active' => true,
        'sort_order' => 10,
    ]);

    $invalidPayloads = [
        'empty code' => [['code' => ''], ['code']],
        'code too long' => [['code' => str_repeat('A', LabTest::MAX_CODE_LENGTH + 1)], ['code']],
        'code with a space' => [['code' => 'CBC 2'], ['code']],
        'code with a slash' => [['code' => 'CBC/ESR'], ['code']],
        'code starting with a dash' => [['code' => '-CBC'], ['code']],
        'code with a non-ascii letter' => [['code' => 'CBÃ‡'], ['code']],
        'non-string code' => [['code' => ['CBC']], ['code']],
        'empty name' => [['name' => ''], ['name']],
        'name too long' => [['name' => str_repeat('a', 256)], ['name']],
        'non-string name' => [['name' => ['Complete Blood Count']], ['name']],
        'missing category' => [['test_category_id' => ''], ['test_category_id']],
        'non-existent category' => [['test_category_id' => 999_999], ['test_category_id']],
        'non-integer category' => [['test_category_id' => 'hematology'], ['test_category_id']],
        'another tenant category' => [['test_category_id' => $otherCategory->id], ['test_category_id']],
        'invalid sample type' => [['sample_type' => 'saliva'], ['sample_type']],
        'non-string sample type' => [['sample_type' => ['blood']], ['sample_type']],
        'method too long' => [['method' => str_repeat('a', 256)], ['method']],
        'non-string method' => [['method' => ['analyzer']], ['method']],
        'missing price' => [['price' => ''], ['price']],
        'negative price' => [['price' => '-0.01'], ['price']],
        'price with three decimals' => [['price' => '1.234'], ['price']],
        'non-numeric price' => [['price' => 'free'], ['price']],
        'non-scalar price' => [['price' => [100]], ['price']],
        'price above the maximum' => [['price' => '10000000.01'], ['price']],
        'zero turnaround' => [['turnaround_hours' => 0], ['turnaround_hours']],
        'turnaround too large' => [['turnaround_hours' => 65_536], ['turnaround_hours']],
        'non-integer turnaround' => [['turnaround_hours' => 'soon'], ['turnaround_hours']],
        'negative sort order' => [['sort_order' => -1], ['sort_order']],
        'sort order too large' => [['sort_order' => 65_536], ['sort_order']],
        'non-integer sort order' => [['sort_order' => 'first'], ['sort_order']],
        'invalid active flag' => [['is_active' => 'maybe'], ['is_active']],
    ];

    foreach ($invalidPayloads as [$overrides, $errors]) {
        $this->actingAs($user)
            ->from(route('catalog.tests.create'))
            ->post(route('catalog.tests.store'), labCatalogPayload($category, $overrides))
            ->assertSessionHasErrors($errors)
            ->assertRedirect(route('catalog.tests.create'));

        $this->actingAs($user)
            ->from(route('catalog.tests.edit', $test))
            ->put(route('catalog.tests.update', $test), labCatalogPayload($category, $overrides))
            ->assertSessionHasErrors($errors)
            ->assertRedirect(route('catalog.tests.edit', $test));
    }

    TenantContext::run($tenant, function () use ($test): void {
        $unchanged = LabTest::query()->findOrFail($test->id);

        expect(LabTest::query()->count())->toBe(1)
            ->and($unchanged->code)->toBe('CBC')
            ->and($unchanged->name)->toBe('Complete Blood Count')
            ->and($unchanged->method)->toBe('Automated analyzer')
            ->and($unchanged->price_minor)->toBe(35_050)
            ->and($unchanged->turnaround_hours)->toBe(24)
            ->and($unchanged->is_active)->toBeTrue()
            ->and($unchanged->sort_order)->toBe(10);
    });
});

test('validation messages name the test fields', function () {
    $user = labCatalogUser(UserRole::Manager);

    $this->actingAs($user)
        ->post(route('catalog.tests.store'), [])
        ->assertSessionHasErrors([
            'code' => 'The test code field is required.',
            'name' => 'The test name field is required.',
            'test_category_id' => 'The category field is required.',
            'sample_type' => 'The sample type field is required.',
            'price' => 'The price field is required.',
        ]);

    $this->actingAs($user)
        ->post(route('catalog.tests.store'), ['code' => 'CBC/ESR', 'price' => '10000000.01'])
        ->assertSessionHasErrors([
            'code' => 'The test code may only contain letters, numbers, dots, dashes and underscores, and must start with a letter or number.',
            'price' => 'The price must not exceed AFN 10,000,000.',
        ]);
});

test('test codes and prices at the limits are accepted', function () {
    $user = labCatalogUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labCatalogCategory($tenant);
    $longestCode = 'A'.str_repeat('B', LabTest::MAX_CODE_LENGTH - 1);

    $this->actingAs($user)
        ->post(route('catalog.tests.store'), labCatalogPayload($category, [
            'code' => 'hb.a1c-2_x',
            'price' => '10000000',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.tests.index'));

    $this->actingAs($user)
        ->post(route('catalog.tests.store'), labCatalogPayload($category, [
            'code' => $longestCode,
            'price' => '0',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.tests.index'));

    $tests = TenantContext::run($tenant, fn () => LabTest::query()->orderBy('id')->get());

    expect($tests->pluck('code')->all())->toBe(['HB.A1C-2_X', $longestCode])
        ->and($tests->pluck('price_minor')->all())->toBe([LabTest::MAX_PRICE_MINOR, 0]);
});

test('test codes are stored uppercase and unique per tenant case-insensitively', function () {
    $user = labCatalogUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labCatalogCategory($tenant, ['name' => 'Hematology']);
    $existing = labCatalogTest($tenant, $category, ['code' => 'CBC', 'name' => 'Complete Blood Count']);
    $second = labCatalogTest($tenant, $category, ['code' => 'ESR', 'name' => 'ESR']);
    $otherUser = labCatalogUser(UserRole::Manager);
    $otherCategory = labCatalogCategory($otherUser->tenant, ['name' => 'Hematology']);

    $this->actingAs($user)
        ->from(route('catalog.tests.create'))
        ->post(route('catalog.tests.store'), labCatalogPayload($category, ['code' => ' cbc ']))
        ->assertSessionHasErrors(['code' => 'The test code has already been taken.'])
        ->assertRedirect(route('catalog.tests.create'));

    $this->actingAs($user)
        ->from(route('catalog.tests.edit', $second))
        ->put(route('catalog.tests.update', $second), labCatalogPayload($category, ['code' => 'cbc']))
        ->assertSessionHasErrors(['code' => 'The test code has already been taken.'])
        ->assertRedirect(route('catalog.tests.edit', $second));

    $this->actingAs($user)
        ->put(route('catalog.tests.update', $existing), labCatalogPayload($category, [
            'code' => 'CBC',
            'name' => 'Complete Blood Count',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.tests.index'));

    $this->actingAs($user)
        ->put(route('catalog.tests.update', $existing), labCatalogPayload($category, [
            'code' => ' hgb ',
            'name' => 'Hemoglobin',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.tests.index'));

    TenantContext::run($tenant, function () use ($existing, $second): void {
        expect(LabTest::query()->count())->toBe(2)
            ->and($existing->fresh()->code)->toBe('HGB')
            ->and($second->fresh()->code)->toBe('ESR');
    });

    $this->actingAs($otherUser)
        ->post(route('catalog.tests.store'), labCatalogPayload($otherCategory, ['code' => 'cbc']))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.tests.index'));

    TenantContext::run($otherUser->tenant, function (): void {
        expect(LabTest::query()->count())->toBe(1)
            ->and(LabTest::query()->sole()->code)->toBe('CBC');
    });
});

test('a duplicate code that slips past validation becomes a validation error', function (Closure $write) {
    $user = labCatalogUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labCatalogCategory($tenant, ['name' => 'Hematology']);
    labCatalogTest($tenant, $category, ['code' => 'CBC', 'name' => 'Complete Blood Count']);
    $other = labCatalogTest($tenant, $category, ['code' => 'ESR', 'name' => 'ESR']);

    $this->actingAs($user);

    try {
        TenantContext::run($tenant, fn () => $write($other, $category));
        $this->fail('Expected a validation error.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toBe(['code' => ['The test code has already been taken.']]);
    }

    TenantContext::run($tenant, function () use ($other): void {
        expect(LabTest::query()->count())->toBe(2)
            ->and($other->fresh()->code)->toBe('ESR')
            ->and(AuditLog::query()->count())->toBe(0);
    });
})->with([
    'create' => [fn (LabTest $other, TestCategory $category) => app(CreateLabTest::class)->handle([
        'code' => 'cbc',
        'name' => 'Duplicated Test',
        'test_category_id' => $category->id,
        'sample_type' => SampleType::Blood,
        'price_minor' => 1_000,
    ])],
    'update' => [fn (LabTest $other, TestCategory $category) => app(UpdateLabTest::class)->handle($other, [
        'code' => 'CBC',
    ])],
]);

test('deactivating a test hides it from active scope while historical order items stay intact', function () {
    $user = labCatalogUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labCatalogCategory($tenant, ['name' => 'Hematology']);
    $test = labCatalogTest($tenant, $category, [
        'code' => 'CBC',
        'name' => 'Complete Blood Count',
        'price_minor' => 35_050,
        'is_active' => true,
    ]);
    $item = TenantContext::run($tenant, fn () => OrderItem::factory()->create([
        'lab_test_id' => $test->id,
        'test_code' => $test->code,
        'test_name' => $test->name,
        'price_minor' => $test->price_minor,
    ]));

    expect(TenantContext::run(
        $tenant,
        fn () => LabTest::query()->active()->whereKey($test->id)->exists(),
    ))->toBeTrue();

    $this->actingAs($user)
        ->patch(route('catalog.tests.deactivate', $test))
        ->assertRedirect(route('catalog.tests.index'))
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'success',
            'message' => 'Test deactivated.',
        ]);

    TenantContext::run($tenant, function () use ($test, $item): void {
        expect(LabTest::query()->active()->whereKey($test->id)->exists())->toBeFalse()
            ->and(LabTest::query()->whereKey($test->id)->exists())->toBeTrue();

        $storedItem = OrderItem::query()->with('labTest')->findOrFail($item->id);

        expect($storedItem->lab_test_id)->toBe($test->id)
            ->and($storedItem->test_code)->toBe('CBC')
            ->and($storedItem->test_name)->toBe('Complete Blood Count')
            ->and($storedItem->price_minor)->toBe(35_050)
            ->and($storedItem->labTest?->id)->toBe($test->id)
            ->and($storedItem->labTest?->is_active)->toBeFalse();
    });

    $this->actingAs($user)
        ->patch(route('catalog.tests.activate', $test))
        ->assertRedirect(route('catalog.tests.index'));

    expect(TenantContext::run(
        $tenant,
        fn () => LabTest::query()->active()->whereKey($test->id)->exists(),
    ))->toBeTrue();
});

test('test changes and price updates are recorded in the audit trail', function () {
    $user = labCatalogUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labCatalogCategory($tenant, ['name' => 'Hematology']);
    $basePayload = labCatalogPayload($category, [
        'code' => 'CBC',
        'name' => 'Complete Blood Count',
        'method' => 'Automated analyzer',
        'price' => '350.50',
        'turnaround_hours' => 24,
        'is_active' => true,
        'sort_order' => 3,
    ]);

    $this->actingAs($user)
        ->post(route('catalog.tests.store'), $basePayload);

    $test = TenantContext::run($tenant, fn () => LabTest::query()->sole());

    $this->actingAs($user)
        ->put(route('catalog.tests.update', $test), [
            ...$basePayload,
            'price' => '450.75',
        ]);

    $this->actingAs($user)
        ->put(route('catalog.tests.update', $test), [
            ...$basePayload,
            'price' => '450.75',
            'name' => 'Complete Blood Picture',
        ]);

    $this->actingAs($user)
        ->patch(route('catalog.tests.deactivate', $test));

    $this->actingAs($user)
        ->patch(route('catalog.tests.activate', $test));

    $logs = TenantContext::run($tenant, fn () => AuditLog::query()->orderBy('id')->get());

    expect($logs->pluck('event')->all())->toBe([
        'catalog.test.created',
        'catalog.test.updated',
        'catalog.test.updated',
        'catalog.test.deactivated',
        'catalog.test.activated',
    ])
        ->and($logs->every(fn (AuditLog $log): bool => $log->user_id === $user->id
            && $log->subject_type === 'lab_test'
            && $log->subject_id === $test->id))->toBeTrue()
        ->and($logs[0]->properties)->toBe([
            'test_category_id' => $category->id,
            'code' => 'CBC',
            'name' => 'Complete Blood Count',
            'sample_type' => 'blood',
            'method' => 'Automated analyzer',
            'price_minor' => 35_050,
            'turnaround_hours' => 24,
            'is_active' => true,
            'sort_order' => 3,
        ])
        ->and($logs[1]->properties)->toBe([
            'old' => ['price_minor' => 35_050],
            'new' => ['price_minor' => 45_075],
        ])
        ->and($logs[2]->properties)->toBe([
            'old' => ['name' => 'Complete Blood Count'],
            'new' => ['name' => 'Complete Blood Picture'],
        ])
        ->and($logs[3]->properties)->toBe([
            'old' => ['is_active' => true],
            'new' => ['is_active' => false],
        ])
        ->and($logs[4]->properties)->toBe([
            'old' => ['is_active' => false],
            'new' => ['is_active' => true],
        ]);
});

test('tenants cannot list, edit, update, activate or deactivate another tenants tests', function () {
    $user = labCatalogUser(UserRole::Manager);
    $ownCategory = labCatalogCategory($user->tenant, ['name' => 'Hematology']);
    $ownTest = labCatalogTest($user->tenant, $ownCategory, [
        'code' => 'CBC',
        'name' => 'Own Complete Blood Count',
    ]);
    $otherUser = labCatalogUser(UserRole::Manager);
    $otherCategory = labCatalogCategory($otherUser->tenant, ['name' => 'Hematology']);
    $otherTest = labCatalogTest($otherUser->tenant, $otherCategory, [
        'code' => 'ESR',
        'name' => 'Other Erythrocyte Sedimentation Rate',
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->get(route('catalog.tests.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tests.data', 1)
            ->where('tests.data.0.id', $ownTest->id)
            ->has('categories', 1)
            ->where('categories.0.id', $ownCategory->id)
        );

    $this->actingAs($user)
        ->get(route('catalog.tests.edit', $otherTest))
        ->assertNotFound();

    $this->actingAs($user)
        ->put(route('catalog.tests.update', $otherTest), labCatalogPayload($ownCategory))
        ->assertNotFound();

    $this->actingAs($user)
        ->patch(route('catalog.tests.deactivate', $otherTest))
        ->assertNotFound();

    $this->actingAs($user)
        ->patch(route('catalog.tests.activate', $otherTest))
        ->assertNotFound();

    TenantContext::run($otherUser->tenant, function () use ($otherTest): void {
        $unchanged = $otherTest->fresh();

        expect($unchanged->code)->toBe('ESR')
            ->and($unchanged->name)->toBe('Other Erythrocyte Sedimentation Rate')
            ->and($unchanged->is_active)->toBeTrue();
    });
});

test('roles without catalog permission cannot access test routes', function (UserRole $role) {
    $user = labCatalogUser($role);
    $tenant = $user->tenant;
    $category = labCatalogCategory($tenant, ['name' => 'Hematology']);
    $test = labCatalogTest($tenant, $category, [
        'code' => 'CBC',
        'name' => 'Complete Blood Count',
        'price_minor' => 35_050,
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->get(route('catalog.tests.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('catalog.tests.create'))
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('catalog.tests.store'), labCatalogPayload($category))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('catalog.tests.edit', $test))
        ->assertForbidden();

    $this->actingAs($user)
        ->put(route('catalog.tests.update', $test), labCatalogPayload($category, [
            'name' => 'Hijacked',
        ]))
        ->assertForbidden();

    $this->actingAs($user)
        ->patch(route('catalog.tests.deactivate', $test))
        ->assertForbidden();

    $this->actingAs($user)
        ->patch(route('catalog.tests.activate', $test))
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('catalog.tests.starter-catalog'))
        ->assertForbidden();

    TenantContext::run($tenant, function () use ($test): void {
        $unchanged = $test->fresh();

        expect(LabTest::query()->count())->toBe(1)
            ->and($unchanged->name)->toBe('Complete Blood Count')
            ->and($unchanged->price_minor)->toBe(35_050)
            ->and($unchanged->is_active)->toBeTrue();
    });
})->with('users without lab catalog permission');

test('platform administrators are forbidden from test routes', function () {
    $admin = User::factory()->platformAdmin()->create();
    $tenant = Tenant::factory()->create();
    $category = labCatalogCategory($tenant, ['name' => 'Hematology']);
    $test = labCatalogTest($tenant, $category, [
        'code' => 'CBC',
        'name' => 'Complete Blood Count',
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('catalog.tests.index'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('catalog.tests.create'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('catalog.tests.store'), labCatalogPayload($category))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('catalog.tests.edit', $test))
        ->assertForbidden();

    $this->actingAs($admin)
        ->put(route('catalog.tests.update', $test), labCatalogPayload($category, [
            'name' => 'Hijacked',
        ]))
        ->assertForbidden();

    $this->actingAs($admin)
        ->patch(route('catalog.tests.deactivate', $test))
        ->assertForbidden();

    $this->actingAs($admin)
        ->patch(route('catalog.tests.activate', $test))
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('catalog.tests.starter-catalog'))
        ->assertForbidden();

    TenantContext::run($tenant, function () use ($test): void {
        $unchanged = $test->fresh();

        expect(LabTest::query()->count())->toBe(1)
            ->and($unchanged->name)->toBe('Complete Blood Count')
            ->and($unchanged->is_active)->toBeTrue();
    });
});

test('guests are redirected to login from test routes', function () {
    $tenant = Tenant::factory()->create();
    $category = labCatalogCategory($tenant, ['name' => 'Hematology']);
    $test = labCatalogTest($tenant, $category, [
        'code' => 'CBC',
        'name' => 'Complete Blood Count',
        'price_minor' => 35_050,
        'is_active' => true,
    ]);

    $this->get(route('catalog.tests.index'))->assertRedirect(route('login'));
    $this->get(route('catalog.tests.create'))->assertRedirect(route('login'));
    $this->post(route('catalog.tests.store'), labCatalogPayload($category))
        ->assertRedirect(route('login'));
    $this->get(route('catalog.tests.edit', $test))->assertRedirect(route('login'));
    $this->put(route('catalog.tests.update', $test), labCatalogPayload($category, [
        'name' => 'Hijacked',
    ]))->assertRedirect(route('login'));
    $this->patch(route('catalog.tests.deactivate', $test))->assertRedirect(route('login'));
    $this->patch(route('catalog.tests.activate', $test))->assertRedirect(route('login'));
    $this->post(route('catalog.tests.starter-catalog'))->assertRedirect(route('login'));

    TenantContext::run($tenant, function () use ($test): void {
        $unchanged = $test->fresh();

        expect(LabTest::query()->count())->toBe(1)
            ->and($unchanged->name)->toBe('Complete Blood Count')
            ->and($unchanged->is_active)->toBeTrue();
    });
});
