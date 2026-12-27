<?php

use App\Enums\InputType;
use App\Enums\SampleType;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\LabTest;
use App\Models\LabTestComponent;
use App\Models\OrderItem;
use App\Models\ReferenceRange;
use App\Models\Result;
use App\Models\Tenant;
use App\Models\TestCategory;
use App\Models\User;
use App\Support\Catalog\ReferenceRangeResolver;
use App\Support\Tenancy\TenantContext;
use Inertia\Testing\AssertableInertia as Assert;

dataset('lab component managers', [
    'owner' => [UserRole::Owner, false],
    'manager' => [UserRole::Manager, false],
    'lab technician' => [UserRole::LabTechnician, false],
    'doctor with owner flag' => [UserRole::Doctor, true],
]);

dataset('users without lab component permission', [
    'doctor' => [UserRole::Doctor],
    'receptionist' => [UserRole::Receptionist],
]);

function labComponentUser(UserRole $role, bool $isOwner = false): User
{
    return User::factory()->create([
        'role' => $role,
        'is_owner' => $isOwner,
    ]);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function labComponentCategory(Tenant $tenant, array $attributes = []): TestCategory
{
    return TenantContext::run($tenant, fn () => TestCategory::factory()->create($attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function labComponentTest(Tenant $tenant, TestCategory $category, array $attributes = []): LabTest
{
    return TenantContext::run($tenant, fn () => LabTest::factory()->create([
        'test_category_id' => $category->id,
        'code' => 'CBC',
        'name' => 'Complete Blood Count',
        'sample_type' => SampleType::Blood,
        'method' => 'Automated analyzer',
        'price_minor' => 35_050,
        'turnaround_hours' => 24,
        'is_active' => true,
        'sort_order' => 3,
        ...$attributes,
    ]));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function labComponentRecord(Tenant $tenant, LabTest $test, array $attributes = []): LabTestComponent
{
    return TenantContext::run($tenant, fn () => LabTestComponent::factory()->create([
        'lab_test_id' => $test->id,
        'name' => 'Hemoglobin',
        'unit' => 'g/dL',
        'input_type' => InputType::Numeric,
        'options' => null,
        'normal_value' => null,
        'is_required' => true,
        'sort_order' => 0,
        ...$attributes,
    ]));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function labComponentRange(Tenant $tenant, LabTestComponent $component, array $attributes = []): ReferenceRange
{
    return TenantContext::run($tenant, fn () => ReferenceRange::factory()->create([
        'lab_test_component_id' => $component->id,
        'gender' => 'any',
        'age_min_months' => null,
        'age_max_months' => null,
        'low' => '12',
        'high' => '17.5',
        'critical_low' => null,
        'critical_high' => null,
        'text_range' => null,
        ...$attributes,
    ]));
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function labComponentNumericRangePayload(array $overrides = []): array
{
    return [
        'gender' => 'any',
        'age_min_months' => null,
        'age_max_months' => null,
        'low' => '12',
        'high' => '17.5',
        'critical_low' => '7',
        'critical_high' => '20',
        ...$overrides,
    ];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function labComponentNumericPayload(array $overrides = []): array
{
    return [
        'name' => 'Hemoglobin',
        'unit' => 'g/dL',
        'input_type' => InputType::Numeric->value,
        'is_required' => true,
        'sort_order' => 2,
        'reference_ranges' => [labComponentNumericRangePayload()],
        ...$overrides,
    ];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function labComponentTextPayload(array $overrides = []): array
{
    return [
        'name' => 'Appearance',
        'unit' => '',
        'input_type' => InputType::Text->value,
        'normal_value' => 'Clear',
        'is_required' => false,
        'sort_order' => 3,
        'reference_ranges' => [
            [
                'gender' => 'any',
                'age_min_months' => null,
                'age_max_months' => null,
                'text_range' => 'Clear',
            ],
        ],
        ...$overrides,
    ];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function labComponentSelectPayload(array $overrides = []): array
{
    return [
        'name' => 'Flag',
        'unit' => '',
        'input_type' => InputType::Select->value,
        'options' => ['Negative', 'Positive'],
        'normal_value' => 'Negative',
        'is_required' => true,
        'sort_order' => 4,
        'reference_ranges' => [
            [
                'gender' => 'any',
                'age_min_months' => null,
                'age_max_months' => null,
                'text_range' => 'Negative',
            ],
        ],
        ...$overrides,
    ];
}

/**
 * @return array<string, mixed>
 */
function labComponentTestPayload(LabTest $test): array
{
    return [
        'id' => $test->id,
        'code' => $test->code,
        'name' => $test->name,
        'test_category_id' => $test->test_category_id,
        'category_name' => $test->category->name,
        'sample_type' => $test->sample_type->value,
        'sample_type_label' => $test->sample_type->label(),
        'method' => $test->method,
        'price_minor' => $test->price_minor,
        'price' => '350.50',
        'price_formatted' => 'AFN 350.50',
        'turnaround_hours' => $test->turnaround_hours,
        'is_active' => $test->is_active,
        'sort_order' => $test->sort_order,
    ];
}

test('component catalog index lists the test components ordered with ranges and result counts', function () {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $otherTenant = Tenant::factory()->create();

    $category = labComponentCategory($tenant, ['name' => 'Hematology']);
    $test = labComponentTest($tenant, $category);
    $otherTest = labComponentTest($tenant, $category, [
        'code' => 'ESR',
        'name' => 'Erythrocyte Sedimentation Rate',
    ]);
    $otherCategory = labComponentCategory($otherTenant, ['name' => 'Hematology']);
    $crossTenantTest = labComponentTest($otherTenant, $otherCategory);

    $glucose = labComponentRecord($tenant, $test, [
        'name' => 'Glucose',
        'unit' => 'mmol/L',
        'input_type' => InputType::Select,
        'options' => ['Negative', 'Positive'],
        'normal_value' => 'Negative',
        'is_required' => true,
        'sort_order' => 5,
    ]);
    $glucoseRange = labComponentRange($tenant, $glucose, [
        'low' => null,
        'high' => null,
        'text_range' => 'Negative',
    ]);

    $appearance = labComponentRecord($tenant, $test, [
        'name' => 'Appearance',
        'unit' => null,
        'input_type' => InputType::Text,
        'normal_value' => 'Clear',
        'is_required' => false,
        'sort_order' => 10,
    ]);

    $creatinine = labComponentRecord($tenant, $test, [
        'name' => 'Creatinine',
        'unit' => 'mg/dL',
        'input_type' => InputType::Numeric,
        'is_required' => true,
        'sort_order' => 10,
    ]);
    $creatinineAnyRange = labComponentRange($tenant, $creatinine, [
        'gender' => 'any',
        'low' => '10',
        'high' => '20',
    ]);
    $creatinineMaleRange = labComponentRange($tenant, $creatinine, [
        'gender' => 'male',
        'age_min_months' => 216,
        'low' => '12',
        'high' => '18',
        'critical_low' => '10',
        'critical_high' => '20',
    ]);

    $otherComponent = labComponentRecord($tenant, $otherTest, ['name' => 'Other Test Component']);
    labComponentRange($tenant, $otherComponent);
    $crossTenantComponent = labComponentRecord($otherTenant, $crossTenantTest, ['name' => 'Cross Tenant Component']);
    labComponentRange($otherTenant, $crossTenantComponent);

    TenantContext::run($tenant, function () use ($test, $glucose): void {
        $item = OrderItem::factory()->create([
            'lab_test_id' => $test->id,
            'test_code' => $test->code,
            'test_name' => $test->name,
            'price_minor' => $test->price_minor,
        ]);

        Result::factory()->create([
            'order_item_id' => $item->id,
            'lab_test_component_id' => $glucose->id,
            'value' => 'Negative',
            'numeric_value' => null,
        ]);
    });

    $expectedTest = TenantContext::run($tenant, fn () => labComponentTestPayload($test->load('category')));

    $this->actingAs($user)
        ->get(route('catalog.tests.components.index', ['test' => $test]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('catalog/tests/components/index')
            ->where('test', $expectedTest)
            ->where('components', [
                [
                    'id' => $glucose->id,
                    'lab_test_id' => $test->id,
                    'name' => 'Glucose',
                    'unit' => 'mmol/L',
                    'input_type' => 'select',
                    'input_type_label' => 'Select',
                    'options' => ['Negative', 'Positive'],
                    'normal_value' => 'Negative',
                    'is_required' => true,
                    'sort_order' => 5,
                    'reference_ranges' => [
                        [
                            'id' => $glucoseRange->id,
                            'gender' => 'any',
                            'age_min_months' => null,
                            'age_max_months' => null,
                            'low' => null,
                            'high' => null,
                            'critical_low' => null,
                            'critical_high' => null,
                            'text_range' => 'Negative',
                        ],
                    ],
                    'results_count' => 1,
                ],
                [
                    'id' => $appearance->id,
                    'lab_test_id' => $test->id,
                    'name' => 'Appearance',
                    'unit' => null,
                    'input_type' => 'text',
                    'input_type_label' => 'Text',
                    'options' => null,
                    'normal_value' => 'Clear',
                    'is_required' => false,
                    'sort_order' => 10,
                    'reference_ranges' => [],
                    'results_count' => 0,
                ],
                [
                    'id' => $creatinine->id,
                    'lab_test_id' => $test->id,
                    'name' => 'Creatinine',
                    'unit' => 'mg/dL',
                    'input_type' => 'numeric',
                    'input_type_label' => 'Numeric',
                    'options' => null,
                    'normal_value' => null,
                    'is_required' => true,
                    'sort_order' => 10,
                    'reference_ranges' => [
                        [
                            'id' => $creatinineAnyRange->id,
                            'gender' => 'any',
                            'age_min_months' => null,
                            'age_max_months' => null,
                            'low' => '10.0000',
                            'high' => '20.0000',
                            'critical_low' => null,
                            'critical_high' => null,
                            'text_range' => null,
                        ],
                        [
                            'id' => $creatinineMaleRange->id,
                            'gender' => 'male',
                            'age_min_months' => 216,
                            'age_max_months' => null,
                            'low' => '12.0000',
                            'high' => '18.0000',
                            'critical_low' => '10.0000',
                            'critical_high' => '20.0000',
                            'text_range' => null,
                        ],
                    ],
                    'results_count' => 0,
                ],
            ])
        );
});

test('component create and edit pages expose the test, component, input types and genders', function () {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labComponentCategory($tenant, ['name' => 'Hematology']);
    $test = labComponentTest($tenant, $category);
    $component = labComponentRecord($tenant, $test, [
        'name' => 'Hemoglobin',
        'unit' => 'g/dL',
        'input_type' => InputType::Numeric,
        'is_required' => false,
        'sort_order' => 7,
    ]);
    $range = labComponentRange($tenant, $component, [
        'gender' => 'female',
        'age_min_months' => 216,
        'age_max_months' => 600,
        'low' => '12',
        'high' => '17.5',
        'critical_low' => '7',
        'critical_high' => '20',
    ]);

    $expectedTest = TenantContext::run($tenant, fn () => labComponentTestPayload($test->load('category')));
    $expectedInputTypes = [
        ['value' => 'numeric', 'label' => 'Numeric'],
        ['value' => 'text', 'label' => 'Text'],
        ['value' => 'select', 'label' => 'Select'],
    ];
    $expectedGenders = [
        ['value' => 'any', 'label' => 'Any'],
        ['value' => 'male', 'label' => 'Male'],
        ['value' => 'female', 'label' => 'Female'],
    ];

    $this->actingAs($user)
        ->get(route('catalog.tests.components.create', ['test' => $test]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('catalog/tests/components/create')
            ->where('test', $expectedTest)
            ->where('input_types', $expectedInputTypes)
            ->where('genders', $expectedGenders)
        );

    $this->actingAs($user)
        ->get(route('catalog.tests.components.edit', [
            'test' => $test,
            'component' => $component,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('catalog/tests/components/edit')
            ->where('test', $expectedTest)
            ->where('component', [
                'id' => $component->id,
                'lab_test_id' => $test->id,
                'name' => 'Hemoglobin',
                'unit' => 'g/dL',
                'input_type' => 'numeric',
                'input_type_label' => 'Numeric',
                'options' => null,
                'normal_value' => null,
                'is_required' => false,
                'sort_order' => 7,
                'reference_ranges' => [
                    [
                        'id' => $range->id,
                        'gender' => 'female',
                        'age_min_months' => 216,
                        'age_max_months' => 600,
                        'low' => '12.0000',
                        'high' => '17.5000',
                        'critical_low' => '7.0000',
                        'critical_high' => '20.0000',
                        'text_range' => null,
                    ],
                ],
            ])
            ->where('input_types', $expectedInputTypes)
            ->where('genders', $expectedGenders)
            ->where('has_results', false)
        );
});

test('permitted roles can access and manage test components', function (UserRole $role, bool $isOwner) {
    $user = labComponentUser($role, $isOwner);
    $tenant = $user->tenant;
    $category = labComponentCategory($tenant, ['name' => 'Hematology']);
    $test = labComponentTest($tenant, $category);

    $this->actingAs($user)
        ->get(route('catalog.tests.components.index', ['test' => $test]))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('catalog.tests.components.create', ['test' => $test]))
        ->assertOk();

    $this->actingAs($user)
        ->post(
            route('catalog.tests.components.store', ['test' => $test]),
            labComponentNumericPayload(),
        )
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.tests.components.index', ['test' => $test]))
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'success',
            'message' => 'Component created.',
        ]);

    $component = TenantContext::run($tenant, fn () => LabTestComponent::query()->sole());

    expect($component->name)->toBe('Hemoglobin')
        ->and($component->referenceRanges()->count())->toBe(1);

    $this->actingAs($user)
        ->get(route('catalog.tests.components.edit', [
            'test' => $test,
            'component' => $component,
        ]))
        ->assertOk();

    $this->actingAs($user)
        ->put(
            route('catalog.tests.components.update', [
                'test' => $test,
                'component' => $component,
            ]),
            labComponentNumericPayload(['name' => 'Hemoglobin A']),
        )
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.tests.components.index', ['test' => $test]))
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'success',
            'message' => 'Component updated.',
        ]);

    expect(TenantContext::run($tenant, fn () => $component->fresh()->name))->toBe('Hemoglobin A');

    $this->actingAs($user)
        ->delete(route('catalog.tests.components.destroy', [
            'test' => $test,
            'component' => $component,
        ]))
        ->assertRedirect(route('catalog.tests.components.index', ['test' => $test]))
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'success',
            'message' => 'Component deleted.',
        ]);

    TenantContext::run($tenant, function (): void {
        expect(LabTestComponent::query()->count())->toBe(0)
            ->and(ReferenceRange::query()->count())->toBe(0);
    });
})->with('lab component managers');

test('numeric component creation normalizes values, ignores protected attributes and audits the snapshot', function () {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $otherTenant = Tenant::factory()->create();
    $category = labComponentCategory($tenant, ['name' => 'Hematology']);
    $test = labComponentTest($tenant, $category);
    $otherCategory = labComponentCategory($otherTenant, ['name' => 'Hematology']);
    $otherTest = labComponentTest($otherTenant, $otherCategory);

    $this->actingAs($user)
        ->post(route('catalog.tests.components.store', ['test' => $test]), [
            'name' => '  Hemoglobin  ',
            'unit' => ' g/dL ',
            'input_type' => 'numeric',
            'options' => ['Ignored'],
            'normal_value' => 'Ignored',
            'is_required' => false,
            'sort_order' => '7',
            'tenant_id' => $otherTenant->id,
            'lab_test_id' => $otherTest->id,
            'reference_ranges' => [
                [
                    'gender' => ' Female ',
                    'age_min_months' => ' 12 ',
                    'age_max_months' => '24',
                    'low' => ' 12.5 ',
                    'high' => '17',
                    'critical_low' => '-2.5',
                    'critical_high' => '',
                    'text_range' => 'ignored',
                ],
                [
                    'gender' => '',
                    'age_min_months' => '',
                    'age_max_months' => '',
                    'low' => '0',
                    'high' => '5',
                ],
            ],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.tests.components.index', ['test' => $test]))
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'success',
            'message' => 'Component created.',
        ]);

    $component = TenantContext::run($tenant, fn () => LabTestComponent::query()->sole());

    expect($component->tenant_id)->toBe($tenant->id)
        ->and($component->lab_test_id)->toBe($test->id)
        ->and($component->name)->toBe('Hemoglobin')
        ->and($component->unit)->toBe('g/dL')
        ->and($component->input_type)->toBe(InputType::Numeric)
        ->and($component->options)->toBeNull()
        ->and($component->normal_value)->toBeNull()
        ->and($component->is_required)->toBeFalse()
        ->and($component->sort_order)->toBe(7);

    $ranges = TenantContext::run(
        $tenant,
        fn () => ReferenceRange::query()->orderBy('id')->get(),
    );

    expect($ranges)->toHaveCount(2)
        ->and($ranges[0]->gender)->toBe('female')
        ->and($ranges[0]->age_min_months)->toBe(12)
        ->and($ranges[0]->age_max_months)->toBe(24)
        ->and($ranges[0]->low)->toBe('12.5000')
        ->and($ranges[0]->high)->toBe('17.0000')
        ->and($ranges[0]->critical_low)->toBe('-2.5000')
        ->and($ranges[0]->critical_high)->toBeNull()
        ->and($ranges[0]->text_range)->toBeNull()
        ->and($ranges[1]->gender)->toBe('any')
        ->and($ranges[1]->age_min_months)->toBeNull()
        ->and($ranges[1]->age_max_months)->toBeNull()
        ->and($ranges[1]->low)->toBe('0.0000')
        ->and($ranges[1]->high)->toBe('5.0000');

    $logs = TenantContext::run($tenant, fn () => AuditLog::query()->sole());

    expect($logs->event)->toBe('catalog.test_component.created')
        ->and($logs->user_id)->toBe($user->id)
        ->and($logs->subject_type)->toBe('lab_test_component')
        ->and($logs->subject_id)->toBe($component->id)
        ->and($logs->description)->toBe('Test component created.')
        ->and($logs->properties)->toBe([
            'lab_test_id' => $test->id,
            'name' => 'Hemoglobin',
            'unit' => 'g/dL',
            'input_type' => 'numeric',
            'options' => null,
            'normal_value' => null,
            'is_required' => false,
            'sort_order' => 7,
            'reference_ranges' => [
                [
                    'gender' => 'female',
                    'age_min_months' => 12,
                    'age_max_months' => 24,
                    'low' => '12.5000',
                    'high' => '17.0000',
                    'critical_low' => '-2.5000',
                    'critical_high' => null,
                    'text_range' => null,
                ],
                [
                    'gender' => 'any',
                    'age_min_months' => null,
                    'age_max_months' => null,
                    'low' => '0.0000',
                    'high' => '5.0000',
                    'critical_low' => null,
                    'critical_high' => null,
                    'text_range' => null,
                ],
            ],
        ]);
});

test('numeric component creation applies defaults and defaults the range gender to any', function () {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labComponentCategory($tenant);
    $test = labComponentTest($tenant, $category);

    $this->actingAs($user)
        ->post(route('catalog.tests.components.store', ['test' => $test]), [
            'name' => 'Hemoglobin',
            'unit' => 'g/dL',
            'input_type' => 'numeric',
            'reference_ranges' => [
                [
                    'low' => '12',
                    'high' => '17.5',
                ],
            ],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.tests.components.index', ['test' => $test]));

    $component = TenantContext::run($tenant, fn () => LabTestComponent::query()->sole());
    $range = TenantContext::run($tenant, fn () => ReferenceRange::query()->sole());

    expect($component->options)->toBeNull()
        ->and($component->normal_value)->toBeNull()
        ->and($component->is_required)->toBeTrue()
        ->and($component->sort_order)->toBe(0)
        ->and($range->gender)->toBe('any')
        ->and($range->age_min_months)->toBeNull()
        ->and($range->age_max_months)->toBeNull()
        ->and($range->low)->toBe('12.0000')
        ->and($range->high)->toBe('17.5000')
        ->and($range->critical_low)->toBeNull()
        ->and($range->critical_high)->toBeNull()
        ->and($range->text_range)->toBeNull();
});

test('text and select component creation normalizes fields and clears irrelevant values', function () {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labComponentCategory($tenant);
    $test = labComponentTest($tenant, $category);

    $this->actingAs($user)
        ->post(route('catalog.tests.components.store', ['test' => $test]), [
            'name' => '  Appearance  ',
            'unit' => '  ',
            'input_type' => 'text',
            'options' => ['Ignored'],
            'normal_value' => '  Clear  ',
            'is_required' => false,
            'sort_order' => '3',
            'reference_ranges' => [
                [
                    'gender' => 'ANY',
                    'low' => '10',
                    'high' => '20',
                    'critical_low' => '1',
                    'critical_high' => '2',
                    'text_range' => '  Clear  ',
                ],
            ],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.tests.components.index', ['test' => $test]));

    $this->actingAs($user)
        ->post(route('catalog.tests.components.store', ['test' => $test]), [
            'name' => 'Flag',
            'unit' => ' ',
            'input_type' => 'select',
            'options' => [' Positive ', '', 'Negative'],
            'normal_value' => ' Negative ',
            'is_required' => true,
            'sort_order' => '4',
            'reference_ranges' => [
                [
                    'gender' => '',
                    'low' => '1',
                    'high' => '2',
                    'critical_low' => '3',
                    'critical_high' => '4',
                    'text_range' => ' Negative ',
                ],
            ],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.tests.components.index', ['test' => $test]));

    TenantContext::run($tenant, function (): void {
        $components = LabTestComponent::query()->with('referenceRanges')->orderBy('id')->get();

        expect($components)->toHaveCount(2)
            ->and($components[0]->name)->toBe('Appearance')
            ->and($components[0]->unit)->toBeNull()
            ->and($components[0]->input_type)->toBe(InputType::Text)
            ->and($components[0]->options)->toBeNull()
            ->and($components[0]->normal_value)->toBe('Clear')
            ->and($components[0]->is_required)->toBeFalse()
            ->and($components[0]->sort_order)->toBe(3)
            ->and($components[0]->referenceRanges)->toHaveCount(1)
            ->and($components[0]->referenceRanges[0]->gender)->toBe('any')
            ->and($components[0]->referenceRanges[0]->age_min_months)->toBeNull()
            ->and($components[0]->referenceRanges[0]->age_max_months)->toBeNull()
            ->and($components[0]->referenceRanges[0]->low)->toBeNull()
            ->and($components[0]->referenceRanges[0]->high)->toBeNull()
            ->and($components[0]->referenceRanges[0]->critical_low)->toBeNull()
            ->and($components[0]->referenceRanges[0]->critical_high)->toBeNull()
            ->and($components[0]->referenceRanges[0]->text_range)->toBe('Clear')
            ->and($components[1]->name)->toBe('Flag')
            ->and($components[1]->unit)->toBeNull()
            ->and($components[1]->input_type)->toBe(InputType::Select)
            ->and($components[1]->options)->toBe(['Positive', 'Negative'])
            ->and($components[1]->normal_value)->toBe('Negative')
            ->and($components[1]->is_required)->toBeTrue()
            ->and($components[1]->sort_order)->toBe(4)
            ->and($components[1]->referenceRanges)->toHaveCount(1)
            ->and($components[1]->referenceRanges[0]->gender)->toBe('any')
            ->and($components[1]->referenceRanges[0]->low)->toBeNull()
            ->and($components[1]->referenceRanges[0]->high)->toBeNull()
            ->and($components[1]->referenceRanges[0]->critical_low)->toBeNull()
            ->and($components[1]->referenceRanges[0]->critical_high)->toBeNull()
            ->and($components[1]->referenceRanges[0]->text_range)->toBe('Negative');
    });
});

test('numeric component validation rejects invalid fields on create and update', function () {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labComponentCategory($tenant);
    $test = labComponentTest($tenant, $category);
    $component = labComponentRecord($tenant, $test, [
        'name' => 'Hemoglobin',
        'unit' => 'g/dL',
        'input_type' => InputType::Numeric,
        'is_required' => true,
        'sort_order' => 2,
    ]);
    $range = labComponentRange($tenant, $component, [
        'low' => '12',
        'high' => '17.5',
        'critical_low' => '7',
        'critical_high' => '20',
    ]);

    $withRange = static fn (array $overrides): array => labComponentNumericPayload([
        'reference_ranges' => [labComponentNumericRangePayload($overrides)],
    ]);

    $invalidPayloads = [
        'empty name' => [labComponentNumericPayload(['name' => '']), ['name']],
        'name too long' => [labComponentNumericPayload(['name' => str_repeat('a', 256)]), ['name']],
        'non-string name' => [labComponentNumericPayload(['name' => ['Hemoglobin']]), ['name']],
        'empty input type' => [labComponentNumericPayload(['input_type' => '']), ['input_type']],
        'invalid input type' => [labComponentNumericPayload(['input_type' => 'number']), ['input_type']],
        'non-string input type' => [labComponentNumericPayload(['input_type' => ['numeric']]), ['input_type']],
        'missing unit for numeric' => [labComponentNumericPayload(['unit' => '']), ['unit']],
        'unit too long' => [labComponentNumericPayload(['unit' => str_repeat('a', 256)]), ['unit']],
        'non-string unit' => [labComponentNumericPayload(['unit' => ['g/dL']]), ['unit']],
        'invalid required flag' => [labComponentNumericPayload(['is_required' => 'maybe']), ['is_required']],
        'negative sort order' => [labComponentNumericPayload(['sort_order' => -1]), ['sort_order']],
        'sort order too large' => [labComponentNumericPayload(['sort_order' => 65_536]), ['sort_order']],
        'non-integer sort order' => [labComponentNumericPayload(['sort_order' => 'first']), ['sort_order']],
        'empty reference ranges' => [labComponentNumericPayload(['reference_ranges' => []]), ['reference_ranges']],
        'non-array reference ranges' => [labComponentNumericPayload(['reference_ranges' => 'none']), ['reference_ranges']],
        'non-array reference range row' => [labComponentNumericPayload(['reference_ranges' => ['bad']]), ['reference_ranges.0']],
        'invalid range gender' => [$withRange(['gender' => 'other']), ['reference_ranges.0.gender']],
        'negative minimum age' => [$withRange(['age_min_months' => -1]), ['reference_ranges.0.age_min_months']],
        'non-integer maximum age' => [$withRange(['age_max_months' => 'soon']), ['reference_ranges.0.age_max_months']],
        'minimum age above 130 years' => [$withRange(['age_min_months' => ReferenceRange::MAX_AGE_MONTHS + 1]), ['reference_ranges.0.age_min_months']],
        'maximum age above 130 years' => [$withRange(['age_max_months' => ReferenceRange::MAX_AGE_MONTHS + 1]), ['reference_ranges.0.age_max_months']],
        'missing low' => [$withRange(['low' => '']), ['reference_ranges.0.low']],
        'non-numeric low' => [$withRange(['low' => 'abc']), ['reference_ranges.0.low']],
        'low with too many decimals' => [$withRange(['low' => '1.23456']), ['reference_ranges.0.low']],
        'low above maximum' => [$withRange(['low' => '100000000']), ['reference_ranges.0.low']],
        'low below minimum' => [$withRange(['low' => '-100000000']), ['reference_ranges.0.low']],
        'missing high' => [$withRange(['high' => '']), ['reference_ranges.0.high']],
        'non-numeric critical low' => [$withRange(['critical_low' => 'abc']), ['reference_ranges.0.critical_low']],
        'critical low with too many decimals' => [$withRange(['critical_low' => '1.23456']), ['reference_ranges.0.critical_low']],
        'critical high above maximum' => [$withRange(['critical_high' => '100000000']), ['reference_ranges.0.critical_high']],
        'critical high below minimum' => [$withRange(['critical_high' => '-100000000']), ['reference_ranges.0.critical_high']],
        'low equal to high' => [$withRange(['low' => '12.0000', 'high' => '12']), ['reference_ranges.0.high']],
        'low above high' => [$withRange(['low' => '18', 'high' => '17.5']), ['reference_ranges.0.high']],
        'critical low equal to low' => [$withRange(['critical_low' => '12']), ['reference_ranges.0.critical_low']],
        'critical low above low' => [$withRange(['critical_low' => '12.0001']), ['reference_ranges.0.critical_low']],
        'critical high equal to high' => [$withRange(['critical_high' => '17.5']), ['reference_ranges.0.critical_high']],
        'critical high below high' => [$withRange(['critical_high' => '17.4999']), ['reference_ranges.0.critical_high']],
        'minimum age above maximum age' => [$withRange(['age_min_months' => 24, 'age_max_months' => 12]), ['reference_ranges.0.age_max_months']],
    ];

    foreach ($invalidPayloads as [$payload, $errors]) {
        $this->actingAs($user)
            ->from(route('catalog.tests.components.create', ['test' => $test]))
            ->post(route('catalog.tests.components.store', ['test' => $test]), $payload)
            ->assertSessionHasErrors($errors)
            ->assertRedirect(route('catalog.tests.components.create', ['test' => $test]));

        $this->actingAs($user)
            ->from(route('catalog.tests.components.edit', [
                'test' => $test,
                'component' => $component,
            ]))
            ->put(route('catalog.tests.components.update', [
                'test' => $test,
                'component' => $component,
            ]), $payload)
            ->assertSessionHasErrors($errors)
            ->assertRedirect(route('catalog.tests.components.edit', [
                'test' => $test,
                'component' => $component,
            ]));
    }

    TenantContext::run($tenant, function () use ($component, $range): void {
        $unchanged = LabTestComponent::query()->findOrFail($component->id);
        $ranges = ReferenceRange::query()->get();

        expect(LabTestComponent::query()->count())->toBe(1)
            ->and($unchanged->name)->toBe('Hemoglobin')
            ->and($unchanged->unit)->toBe('g/dL')
            ->and($unchanged->is_required)->toBeTrue()
            ->and($unchanged->sort_order)->toBe(2)
            ->and($ranges)->toHaveCount(1)
            ->and($ranges[0]->id)->toBe($range->id)
            ->and($ranges[0]->low)->toBe('12.0000')
            ->and($ranges[0]->high)->toBe('17.5000');
    });
});

test('text and select component validation rejects invalid fields on create and update', function () {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labComponentCategory($tenant);
    $test = labComponentTest($tenant, $category);

    $select = labComponentRecord($tenant, $test, [
        'name' => 'Flag',
        'unit' => 'mg/L',
        'input_type' => InputType::Select,
        'options' => ['Negative', 'Positive'],
        'normal_value' => 'Negative',
        'is_required' => true,
        'sort_order' => 4,
    ]);
    $selectRange = labComponentRange($tenant, $select, [
        'low' => null,
        'high' => null,
        'text_range' => 'Negative',
    ]);

    $text = labComponentRecord($tenant, $test, [
        'name' => 'Appearance',
        'unit' => null,
        'input_type' => InputType::Text,
        'normal_value' => 'Clear',
        'is_required' => false,
        'sort_order' => 3,
    ]);
    $textRange = labComponentRange($tenant, $text, [
        'low' => null,
        'high' => null,
        'text_range' => 'Clear',
    ]);

    $withSelectRange = static fn (array $overrides): array => labComponentSelectPayload([
        'reference_ranges' => [[
            'gender' => 'any',
            'age_min_months' => null,
            'age_max_months' => null,
            'text_range' => 'Negative',
            ...$overrides,
        ]],
    ]);

    $withTextRange = static fn (array $overrides): array => labComponentTextPayload([
        'reference_ranges' => [[
            'gender' => 'any',
            'age_min_months' => null,
            'age_max_months' => null,
            'text_range' => 'Clear',
            ...$overrides,
        ]],
    ]);

    $invalidSelectPayloads = [
        'missing normal value' => [labComponentSelectPayload(['normal_value' => '']), ['normal_value']],
        'normal value too long' => [labComponentSelectPayload(['normal_value' => str_repeat('a', 256)]), ['normal_value']],
        'non-string normal value' => [labComponentSelectPayload(['normal_value' => ['Negative']]), ['normal_value']],
        'unit too long' => [labComponentSelectPayload(['unit' => str_repeat('a', 256)]), ['unit']],
        'non-string unit' => [labComponentSelectPayload(['unit' => ['mg/L']]), ['unit']],
        'empty options' => [labComponentSelectPayload(['options' => []]), ['options']],
        'non-array options' => [labComponentSelectPayload(['options' => 'Negative,Positive']), ['options']],
        'blank options' => [labComponentSelectPayload(['options' => [' ', '']]), ['options']],
        'non-string option' => [labComponentSelectPayload(['options' => [['Negative']]]), ['options.0']],
        'duplicate options after trimming' => [labComponentSelectPayload(['options' => ['Negative', ' Negative ']]), ['options.1']],
        'duplicate options ignoring case' => [labComponentSelectPayload(['options' => ['Negative', 'NEGATIVE']]), ['options.1']],
        'option too long' => [labComponentSelectPayload(['options' => ['Negative', str_repeat('a', 256)]]), ['options.1']],
        'normal value not among the options' => [labComponentSelectPayload(['normal_value' => 'Maybe']), ['normal_value']],
        'normal value differing from an option in case' => [labComponentSelectPayload(['normal_value' => 'negative']), ['normal_value']],
        'missing text range' => [$withSelectRange(['text_range' => '']), ['reference_ranges.0.text_range']],
        'text range too long' => [$withSelectRange(['text_range' => str_repeat('a', 256)]), ['reference_ranges.0.text_range']],
        'non-string text range' => [$withSelectRange(['text_range' => ['Negative']]), ['reference_ranges.0.text_range']],
        'invalid range gender' => [$withSelectRange(['gender' => 'other']), ['reference_ranges.0.gender']],
        'negative minimum age' => [$withSelectRange(['age_min_months' => -1]), ['reference_ranges.0.age_min_months']],
        'non-integer maximum age' => [$withSelectRange(['age_max_months' => 'soon']), ['reference_ranges.0.age_max_months']],
        'minimum age above maximum age' => [$withSelectRange(['age_min_months' => 12, 'age_max_months' => 6]), ['reference_ranges.0.age_max_months']],
    ];

    $invalidTextPayloads = [
        'missing normal value' => [labComponentTextPayload(['normal_value' => '']), ['normal_value']],
        'normal value too long' => [labComponentTextPayload(['normal_value' => str_repeat('a', 256)]), ['normal_value']],
        'non-string normal value' => [labComponentTextPayload(['normal_value' => ['Clear']]), ['normal_value']],
        'missing text range' => [$withTextRange(['text_range' => '']), ['reference_ranges.0.text_range']],
        'text range too long' => [$withTextRange(['text_range' => str_repeat('a', 256)]), ['reference_ranges.0.text_range']],
        'non-string text range' => [$withTextRange(['text_range' => ['Clear']]), ['reference_ranges.0.text_range']],
        'invalid range gender' => [$withTextRange(['gender' => 'other']), ['reference_ranges.0.gender']],
        'minimum age above maximum age' => [$withTextRange(['age_min_months' => 12, 'age_max_months' => 6]), ['reference_ranges.0.age_max_months']],
    ];

    foreach ($invalidSelectPayloads as [$payload, $errors]) {
        $this->actingAs($user)
            ->from(route('catalog.tests.components.create', ['test' => $test]))
            ->post(route('catalog.tests.components.store', ['test' => $test]), $payload)
            ->assertSessionHasErrors($errors)
            ->assertRedirect(route('catalog.tests.components.create', ['test' => $test]));

        $this->actingAs($user)
            ->from(route('catalog.tests.components.edit', [
                'test' => $test,
                'component' => $select,
            ]))
            ->put(route('catalog.tests.components.update', [
                'test' => $test,
                'component' => $select,
            ]), $payload)
            ->assertSessionHasErrors($errors)
            ->assertRedirect(route('catalog.tests.components.edit', [
                'test' => $test,
                'component' => $select,
            ]));
    }

    foreach ($invalidTextPayloads as [$payload, $errors]) {
        $this->actingAs($user)
            ->from(route('catalog.tests.components.create', ['test' => $test]))
            ->post(route('catalog.tests.components.store', ['test' => $test]), $payload)
            ->assertSessionHasErrors($errors)
            ->assertRedirect(route('catalog.tests.components.create', ['test' => $test]));

        $this->actingAs($user)
            ->from(route('catalog.tests.components.edit', [
                'test' => $test,
                'component' => $text,
            ]))
            ->put(route('catalog.tests.components.update', [
                'test' => $test,
                'component' => $text,
            ]), $payload)
            ->assertSessionHasErrors($errors)
            ->assertRedirect(route('catalog.tests.components.edit', [
                'test' => $test,
                'component' => $text,
            ]));
    }

    TenantContext::run($tenant, function () use ($select, $selectRange, $text, $textRange): void {
        $freshSelect = LabTestComponent::query()->with('referenceRanges')->findOrFail($select->id);
        $freshText = LabTestComponent::query()->with('referenceRanges')->findOrFail($text->id);

        expect(LabTestComponent::query()->count())->toBe(2)
            ->and($freshSelect->name)->toBe('Flag')
            ->and($freshSelect->unit)->toBe('mg/L')
            ->and($freshSelect->options)->toBe(['Negative', 'Positive'])
            ->and($freshSelect->normal_value)->toBe('Negative')
            ->and($freshSelect->referenceRanges)->toHaveCount(1)
            ->and($freshSelect->referenceRanges[0]->id)->toBe($selectRange->id)
            ->and($freshText->name)->toBe('Appearance')
            ->and($freshText->normal_value)->toBe('Clear')
            ->and($freshText->referenceRanges)->toHaveCount(1)
            ->and($freshText->referenceRanges[0]->id)->toBe($textRange->id);
    });
});

test('component validation messages name fields and reject duplicate ranges', function () {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labComponentCategory($tenant);
    $test = labComponentTest($tenant, $category);

    $this->actingAs($user)
        ->post(route('catalog.tests.components.store', ['test' => $test]), [])
        ->assertSessionHasErrors([
            'name' => 'The component name field is required.',
            'input_type' => 'The input type field is required.',
        ]);

    $payloadWithoutRanges = labComponentNumericPayload();
    unset($payloadWithoutRanges['reference_ranges']);

    $this->actingAs($user)
        ->post(route('catalog.tests.components.store', ['test' => $test]), $payloadWithoutRanges)
        ->assertSessionHasErrors([
            'reference_ranges' => 'A numeric component requires at least one reference range.',
        ]);

    $this->actingAs($user)
        ->post(route('catalog.tests.components.store', ['test' => $test]), [
            'name' => 'Flag',
            'input_type' => 'select',
            'normal_value' => '',
            'options' => [],
        ])
        ->assertSessionHasErrors([
            'normal_value' => 'The normal value field is required.',
            'options' => 'The options field is required.',
        ]);

    $this->actingAs($user)
        ->post(route('catalog.tests.components.store', ['test' => $test]), labComponentSelectPayload(['normal_value' => 'Maybe']))
        ->assertSessionHasErrors([
            'normal_value' => 'The normal value must be one of the options.',
        ]);

    $this->actingAs($user)
        ->post(route('catalog.tests.components.store', ['test' => $test]), labComponentNumericPayload([
            'reference_ranges' => [
                labComponentNumericRangePayload(['low' => '18', 'high' => '17']),
                labComponentNumericRangePayload(['gender' => 'male', 'low' => '12', 'high' => '17']),
                labComponentNumericRangePayload(['gender' => ' male ', 'low' => '12.0', 'high' => '17.0000']),
            ],
        ]))
        ->assertSessionHasErrors([
            'reference_ranges.0.high' => 'Range 1: the high value must be greater than the low value.',
            'reference_ranges.2' => 'Range 3 duplicates Range 2.',
        ]);

    TenantContext::run($tenant, function (): void {
        expect(LabTestComponent::query()->count())->toBe(0)
            ->and(ReferenceRange::query()->count())->toBe(0);
    });
});

test('numeric component validation names rows for critical bounds and age order', function () {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labComponentCategory($tenant);
    $test = labComponentTest($tenant, $category);

    $this->actingAs($user)
        ->from(route('catalog.tests.components.create', ['test' => $test]))
        ->post(route('catalog.tests.components.store', ['test' => $test]), labComponentNumericPayload([
            'reference_ranges' => [
                labComponentNumericRangePayload(['gender' => 'male']),
                labComponentNumericRangePayload([
                    'gender' => 'female',
                    'age_min_months' => 24,
                    'age_max_months' => 12,
                    'critical_low' => '12',
                    'critical_high' => '17.5',
                ]),
            ],
        ]))
        ->assertSessionHasErrors([
            'reference_ranges.1.critical_low' => 'Range 2: the critical low value must be less than the low value.',
            'reference_ranges.1.critical_high' => 'Range 2: the critical high value must be greater than the high value.',
            'reference_ranges.1.age_max_months' => 'Range 2: the maximum age must be greater than or equal to the minimum age.',
        ])
        ->assertRedirect(route('catalog.tests.components.create', ['test' => $test]));

    TenantContext::run($tenant, function (): void {
        expect(LabTestComponent::query()->count())->toBe(0)
            ->and(ReferenceRange::query()->count())->toBe(0);
    });
});

test('numeric component validation rejects same-gender overlapping age bands and names both rows', function () {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labComponentCategory($tenant);
    $test = labComponentTest($tenant, $category);

    $this->actingAs($user)
        ->from(route('catalog.tests.components.create', ['test' => $test]))
        ->post(route('catalog.tests.components.store', ['test' => $test]), labComponentNumericPayload([
            'reference_ranges' => [
                labComponentNumericRangePayload([
                    'gender' => 'female',
                    'age_min_months' => 0,
                    'age_max_months' => 12,
                ]),
                labComponentNumericRangePayload([
                    'gender' => 'female',
                    'age_min_months' => 12,
                    'age_max_months' => 24,
                ]),
                labComponentNumericRangePayload([
                    'gender' => 'male',
                    'age_min_months' => 0,
                    'age_max_months' => 12,
                ]),
                labComponentNumericRangePayload([
                    'gender' => 'any',
                    'age_min_months' => 0,
                    'age_max_months' => 12,
                ]),
            ],
        ]))
        ->assertSessionHasErrors([
            'reference_ranges.1' => 'Range 2 conflicts with Range 1: their age bands overlap for the same gender.',
        ])
        ->assertSessionDoesntHaveErrors(['reference_ranges.2', 'reference_ranges.3'])
        ->assertRedirect(route('catalog.tests.components.create', ['test' => $test]));

    TenantContext::run($tenant, function (): void {
        expect(LabTestComponent::query()->count())->toBe(0)
            ->and(ReferenceRange::query()->count())->toBe(0);
    });
});

test('updating a component rejects conflicting ranges and keeps the existing ranges', function () {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labComponentCategory($tenant);
    $test = labComponentTest($tenant, $category);
    $component = labComponentRecord($tenant, $test);
    $range = labComponentRange($tenant, $component, [
        'gender' => 'female',
        'age_min_months' => 0,
        'age_max_months' => 12,
    ]);

    $this->actingAs($user)
        ->from(route('catalog.tests.components.edit', [
            'test' => $test,
            'component' => $component,
        ]))
        ->put(route('catalog.tests.components.update', [
            'test' => $test,
            'component' => $component,
        ]), labComponentNumericPayload([
            'reference_ranges' => [
                labComponentNumericRangePayload([
                    'gender' => 'female',
                    'age_min_months' => 0,
                    'age_max_months' => 12,
                ]),
                labComponentNumericRangePayload([
                    'gender' => 'female',
                    'age_min_months' => 12,
                    'age_max_months' => 24,
                ]),
            ],
        ]))
        ->assertSessionHasErrors([
            'reference_ranges.1' => 'Range 2 conflicts with Range 1: their age bands overlap for the same gender.',
        ])
        ->assertRedirect(route('catalog.tests.components.edit', [
            'test' => $test,
            'component' => $component,
        ]));

    TenantContext::run($tenant, function () use ($component, $range): void {
        $ranges = ReferenceRange::query()->get();

        expect($ranges)->toHaveCount(1)
            ->and($ranges[0]->id)->toBe($range->id)
            ->and($ranges[0]->gender)->toBe('female')
            ->and($ranges[0]->age_min_months)->toBe(0)
            ->and($ranges[0]->age_max_months)->toBe(12)
            ->and(LabTestComponent::query()->findOrFail($component->id)->name)->toBe('Hemoglobin');
    });
});

test('numeric component validation accepts disjoint age bands, open-ended ranges and cross-gender overlaps', function () {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labComponentCategory($tenant);
    $test = labComponentTest($tenant, $category);

    $this->actingAs($user)
        ->post(route('catalog.tests.components.store', ['test' => $test]), labComponentNumericPayload([
            'reference_ranges' => [
                labComponentNumericRangePayload([
                    'gender' => 'female',
                    'age_min_months' => 0,
                    'age_max_months' => 12,
                ]),
                labComponentNumericRangePayload([
                    'gender' => 'female',
                    'age_min_months' => 13,
                    'age_max_months' => 24,
                ]),
                labComponentNumericRangePayload([
                    'gender' => 'female',
                    'age_min_months' => 25,
                    'age_max_months' => null,
                ]),
                labComponentNumericRangePayload([
                    'gender' => 'male',
                    'age_min_months' => 0,
                    'age_max_months' => 12,
                ]),
                labComponentNumericRangePayload([
                    'gender' => 'any',
                    'age_min_months' => 0,
                    'age_max_months' => 12,
                ]),
            ],
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.tests.components.index', ['test' => $test]));

    TenantContext::run($tenant, function (): void {
        $ranges = ReferenceRange::query()->orderBy('id')->get();

        expect($ranges)->toHaveCount(5)
            ->and($ranges->pluck('gender')->all())->toBe(['female', 'female', 'female', 'male', 'any'])
            ->and($ranges->pluck('age_min_months')->all())->toBe([0, 13, 25, 0, 0])
            ->and($ranges->pluck('age_max_months')->all())->toBe([12, 24, null, 12, 12]);
    });
});

test('text and select component validation rejects overlapping age bands', function (string $inputType) {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labComponentCategory($tenant);
    $test = labComponentTest($tenant, $category);
    $ranges = [
        [
            'gender' => 'any',
            'age_min_months' => 0,
            'age_max_months' => 12,
            'text_range' => $inputType === 'select' ? 'Negative' : 'Clear',
        ],
        [
            'gender' => 'any',
            'age_min_months' => 12,
            'age_max_months' => 24,
            'text_range' => $inputType === 'select' ? 'Positive' : 'Cloudy',
        ],
    ];
    $payload = $inputType === 'select'
        ? labComponentSelectPayload(['reference_ranges' => $ranges])
        : labComponentTextPayload(['reference_ranges' => $ranges]);

    $this->actingAs($user)
        ->post(route('catalog.tests.components.store', ['test' => $test]), $payload)
        ->assertSessionHasErrors([
            'reference_ranges.1' => 'Range 2 conflicts with Range 1: their age bands overlap for the same gender.',
        ]);

    TenantContext::run($tenant, function (): void {
        expect(LabTestComponent::query()->count())->toBe(0)
            ->and(ReferenceRange::query()->count())->toBe(0);
    });
})->with(['select', 'text']);

test('component validation caps the number of reference ranges', function () {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labComponentCategory($tenant);
    $test = labComponentTest($tenant, $category);
    $numericRanges = fn (int $count): array => array_map(
        fn (int $month): array => labComponentNumericRangePayload([
            'age_min_months' => $month,
            'age_max_months' => $month,
        ]),
        range(0, $count - 1),
    );
    $textRanges = array_map(
        fn (int $month): array => [
            'gender' => 'any',
            'age_min_months' => $month,
            'age_max_months' => $month,
            'text_range' => 'Clear',
        ],
        range(0, ReferenceRange::MAX_PER_COMPONENT),
    );
    $tooMany = 'A component may have at most '.ReferenceRange::MAX_PER_COMPONENT.' reference ranges.';

    $this->actingAs($user)
        ->post(route('catalog.tests.components.store', ['test' => $test]), labComponentNumericPayload([
            'reference_ranges' => $numericRanges(ReferenceRange::MAX_PER_COMPONENT + 1),
        ]))
        ->assertSessionHasErrors(['reference_ranges' => $tooMany]);

    $this->actingAs($user)
        ->post(route('catalog.tests.components.store', ['test' => $test]), labComponentTextPayload([
            'reference_ranges' => $textRanges,
        ]))
        ->assertSessionHasErrors(['reference_ranges' => $tooMany]);

    $component = labComponentRecord($tenant, $test);

    $this->actingAs($user)
        ->put(route('catalog.tests.components.update', [
            'test' => $test,
            'component' => $component,
        ]), labComponentNumericPayload([
            'reference_ranges' => $numericRanges(ReferenceRange::MAX_PER_COMPONENT + 1),
        ]))
        ->assertSessionHasErrors(['reference_ranges' => $tooMany]);

    TenantContext::run($tenant, function () use ($component): void {
        expect(LabTestComponent::query()->count())->toBe(1)
            ->and(ReferenceRange::query()->count())->toBe(0)
            ->and(LabTestComponent::query()->findOrFail($component->id)->name)->toBe('Hemoglobin');
    });

    $this->actingAs($user)
        ->post(route('catalog.tests.components.store', ['test' => $test]), labComponentNumericPayload([
            'reference_ranges' => $numericRanges(ReferenceRange::MAX_PER_COMPONENT),
        ]))
        ->assertSessionHasNoErrors();

    TenantContext::run($tenant, function (): void {
        expect(LabTestComponent::query()->count())->toBe(2)
            ->and(ReferenceRange::query()->count())->toBe(ReferenceRange::MAX_PER_COMPONENT);
    });
});

test('component update preserves omitted ranges and requires a range for numeric components', function () {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labComponentCategory($tenant);
    $test = labComponentTest($tenant, $category);

    $numeric = labComponentRecord($tenant, $test, [
        'name' => 'Hemoglobin',
        'unit' => 'g/dL',
        'input_type' => InputType::Numeric,
        'is_required' => false,
        'sort_order' => 9,
    ]);
    $numericRange = labComponentRange($tenant, $numeric, [
        'low' => '12',
        'high' => '17.5',
    ]);

    $this->actingAs($user)
        ->put(route('catalog.tests.components.update', [
            'test' => $test,
            'component' => $numeric,
        ]), [
            'name' => 'Hemoglobin A',
            'unit' => 'g/dL',
            'input_type' => 'numeric',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.tests.components.index', ['test' => $test]));

    TenantContext::run($tenant, function () use ($numeric, $numericRange): void {
        $updated = LabTestComponent::query()->findOrFail($numeric->id);
        $ranges = ReferenceRange::query()->get();

        expect($updated->name)->toBe('Hemoglobin A')
            ->and($updated->is_required)->toBeFalse()
            ->and($updated->sort_order)->toBe(9)
            ->and($ranges)->toHaveCount(1)
            ->and($ranges[0]->id)->toBe($numericRange->id);
    });

    $this->actingAs($user)
        ->put(route('catalog.tests.components.update', [
            'test' => $test,
            'component' => $numeric,
        ]), [
            'name' => 'Hemoglobin A',
            'unit' => 'g/dL',
            'input_type' => 'numeric',
            'reference_ranges' => [],
        ])
        ->assertSessionHasErrors(['reference_ranges']);

    $rangeless = labComponentRecord($tenant, $test, [
        'name' => 'Rangeless',
        'unit' => 'U/L',
        'input_type' => InputType::Numeric,
    ]);

    $this->actingAs($user)
        ->put(route('catalog.tests.components.update', [
            'test' => $test,
            'component' => $rangeless,
        ]), [
            'name' => 'Rangeless Updated',
            'unit' => 'U/L',
            'input_type' => 'numeric',
        ])
        ->assertSessionHasErrors([
            'reference_ranges' => 'A numeric component requires at least one reference range.',
        ]);

    TenantContext::run($tenant, function () use ($numeric, $numericRange, $rangeless): void {
        $unchanged = LabTestComponent::query()->findOrFail($numeric->id);
        $rangelessFresh = LabTestComponent::query()->findOrFail($rangeless->id);
        $ranges = ReferenceRange::query()->get();

        expect($unchanged->name)->toBe('Hemoglobin A')
            ->and($rangelessFresh->name)->toBe('Rangeless')
            ->and($ranges)->toHaveCount(1)
            ->and($ranges[0]->id)->toBe($numericRange->id);
    });

    $text = labComponentRecord($tenant, $test, [
        'name' => 'Appearance',
        'unit' => null,
        'input_type' => InputType::Text,
        'normal_value' => 'Clear',
    ]);
    $textRange = labComponentRange($tenant, $text, [
        'low' => null,
        'high' => null,
        'text_range' => 'Clear',
    ]);

    $this->actingAs($user)
        ->put(route('catalog.tests.components.update', [
            'test' => $test,
            'component' => $text,
        ]), [
            'name' => 'Appearance',
            'input_type' => 'text',
            'normal_value' => 'Clear',
        ])
        ->assertSessionHasNoErrors();

    expect(TenantContext::run($tenant, fn () => ReferenceRange::query()->whereKey($textRange->id)->exists()))
        ->toBeTrue();

    $this->actingAs($user)
        ->put(route('catalog.tests.components.update', [
            'test' => $test,
            'component' => $text,
        ]), [
            'name' => 'Appearance',
            'input_type' => 'text',
            'normal_value' => 'Clear',
            'reference_ranges' => [],
        ])
        ->assertSessionHasNoErrors();

    expect(TenantContext::run($tenant, fn () => ReferenceRange::query()->whereKey($textRange->id)->exists()))
        ->toBeFalse();
});

test('component update replaces ranges and audits only effective changes', function () {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labComponentCategory($tenant);
    $test = labComponentTest($tenant, $category);

    $this->actingAs($user)
        ->post(
            route('catalog.tests.components.store', ['test' => $test]),
            labComponentNumericPayload(),
        )
        ->assertSessionHasNoErrors();

    $component = TenantContext::run($tenant, fn () => LabTestComponent::query()->sole());
    $oldRange = TenantContext::run($tenant, fn () => ReferenceRange::query()->sole());

    $this->actingAs($user)
        ->put(route('catalog.tests.components.update', [
            'test' => $test,
            'component' => $component,
        ]), [
            'name' => 'Hemoglobin',
            'unit' => 'g/dL',
            'input_type' => 'numeric',
            'is_required' => true,
            'sort_order' => 2,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.tests.components.index', ['test' => $test]))
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'success',
            'message' => 'Component updated.',
        ]);

    expect(TenantContext::run($tenant, fn () => AuditLog::query()->count()))->toBe(1);

    $this->actingAs($user)
        ->put(route('catalog.tests.components.update', [
            'test' => $test,
            'component' => $component,
        ]), labComponentNumericPayload([
            'name' => 'Hemoglobin A',
            'unit' => 'mmol/L',
            'reference_ranges' => [
                labComponentNumericRangePayload([
                    'low' => '13',
                    'high' => '18',
                    'critical_low' => '7.5',
                    'critical_high' => '20.5',
                ]),
                labComponentNumericRangePayload([
                    'gender' => 'male',
                    'age_min_months' => 216,
                    'low' => '14',
                    'high' => '19',
                    'critical_low' => '8',
                    'critical_high' => '21',
                ]),
            ],
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('catalog.tests.components.index', ['test' => $test]));

    TenantContext::run($tenant, function () use ($component, $oldRange, $user): void {
        $updated = LabTestComponent::query()->with('referenceRanges')->findOrFail($component->id);
        $ranges = $updated->referenceRanges->sortBy('id')->values();
        $logs = AuditLog::query()->orderBy('id')->get();

        expect($updated->name)->toBe('Hemoglobin A')
            ->and($updated->unit)->toBe('mmol/L')
            ->and($ranges)->toHaveCount(2)
            ->and(ReferenceRange::query()->whereKey($oldRange->id)->exists())->toBeFalse()
            ->and($ranges[0]->gender)->toBe('any')
            ->and($ranges[0]->age_min_months)->toBeNull()
            ->and($ranges[0]->low)->toBe('13.0000')
            ->and($ranges[0]->high)->toBe('18.0000')
            ->and($ranges[0]->critical_low)->toBe('7.5000')
            ->and($ranges[0]->critical_high)->toBe('20.5000')
            ->and($ranges[1]->gender)->toBe('male')
            ->and($ranges[1]->age_min_months)->toBe(216)
            ->and($ranges[1]->age_max_months)->toBeNull()
            ->and($ranges[1]->low)->toBe('14.0000')
            ->and($ranges[1]->high)->toBe('19.0000')
            ->and($ranges[1]->critical_low)->toBe('8.0000')
            ->and($ranges[1]->critical_high)->toBe('21.0000')
            ->and($logs->pluck('event')->all())->toBe([
                'catalog.test_component.created',
                'catalog.test_component.updated',
            ]);

        $updateLog = $logs[1];

        expect($updateLog->user_id)->toBe($user->id)
            ->and($updateLog->subject_type)->toBe('lab_test_component')
            ->and($updateLog->subject_id)->toBe($component->id)
            ->and($updateLog->description)->toBe('Test component updated.')
            ->and($updateLog->properties)->toBe([
                'old' => [
                    'name' => 'Hemoglobin',
                    'unit' => 'g/dL',
                    'reference_ranges' => [
                        [
                            'gender' => 'any',
                            'age_min_months' => null,
                            'age_max_months' => null,
                            'low' => '12.0000',
                            'high' => '17.5000',
                            'critical_low' => '7.0000',
                            'critical_high' => '20.0000',
                            'text_range' => null,
                        ],
                    ],
                ],
                'new' => [
                    'name' => 'Hemoglobin A',
                    'unit' => 'mmol/L',
                    'reference_ranges' => [
                        [
                            'gender' => 'any',
                            'age_min_months' => null,
                            'age_max_months' => null,
                            'low' => '13.0000',
                            'high' => '18.0000',
                            'critical_low' => '7.5000',
                            'critical_high' => '20.5000',
                            'text_range' => null,
                        ],
                        [
                            'gender' => 'male',
                            'age_min_months' => 216,
                            'age_max_months' => null,
                            'low' => '14.0000',
                            'high' => '19.0000',
                            'critical_low' => '8.0000',
                            'critical_high' => '21.0000',
                            'text_range' => null,
                        ],
                    ],
                ],
            ]);
    });
});

test('component deletion removes ranges and writes an audit snapshot when no results exist', function () {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labComponentCategory($tenant);
    $test = labComponentTest($tenant, $category);
    $component = labComponentRecord($tenant, $test, [
        'name' => 'Hemoglobin',
        'unit' => 'g/dL',
        'input_type' => InputType::Numeric,
        'is_required' => true,
        'sort_order' => 6,
    ]);
    $firstRange = labComponentRange($tenant, $component, [
        'gender' => 'any',
        'low' => '12',
        'high' => '17.5',
    ]);
    $secondRange = labComponentRange($tenant, $component, [
        'gender' => 'female',
        'age_min_months' => 216,
        'low' => '11.5',
        'high' => '16.5',
        'critical_low' => '8',
        'critical_high' => '19',
    ]);

    $this->actingAs($user)
        ->delete(route('catalog.tests.components.destroy', [
            'test' => $test,
            'component' => $component,
        ]))
        ->assertRedirect(route('catalog.tests.components.index', ['test' => $test]))
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'success',
            'message' => 'Component deleted.',
        ]);

    TenantContext::run($tenant, function () use ($component, $firstRange, $secondRange): void {
        $log = AuditLog::query()->sole();

        expect(LabTestComponent::query()->whereKey($component->id)->exists())->toBeFalse()
            ->and(ReferenceRange::query()->whereKey([$firstRange->id, $secondRange->id])->exists())->toBeFalse()
            ->and($log->event)->toBe('catalog.test_component.deleted')
            ->and($log->subject_type)->toBe('lab_test_component')
            ->and($log->subject_id)->toBe($component->id)
            ->and($log->description)->toBe('Test component deleted.')
            ->and($log->properties)->toBe([
                'lab_test_id' => $component->lab_test_id,
                'name' => 'Hemoglobin',
                'unit' => 'g/dL',
                'input_type' => 'numeric',
                'options' => null,
                'normal_value' => null,
                'is_required' => true,
                'sort_order' => 6,
                'reference_ranges' => [
                    [
                        'gender' => 'any',
                        'age_min_months' => null,
                        'age_max_months' => null,
                        'low' => '12.0000',
                        'high' => '17.5000',
                        'critical_low' => null,
                        'critical_high' => null,
                        'text_range' => null,
                    ],
                    [
                        'gender' => 'female',
                        'age_min_months' => 216,
                        'age_max_months' => null,
                        'low' => '11.5000',
                        'high' => '16.5000',
                        'critical_low' => '8.0000',
                        'critical_high' => '19.0000',
                        'text_range' => null,
                    ],
                ],
            ]);
    });
});

test('component deletion is blocked when recorded results reference the component', function () {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labComponentCategory($tenant);
    $test = labComponentTest($tenant, $category);
    $component = labComponentRecord($tenant, $test, ['name' => 'Hemoglobin']);
    $range = labComponentRange($tenant, $component);

    TenantContext::run($tenant, function () use ($test, $component): void {
        $item = OrderItem::factory()->create([
            'lab_test_id' => $test->id,
            'test_code' => $test->code,
            'test_name' => $test->name,
            'price_minor' => $test->price_minor,
        ]);

        Result::factory()->create([
            'order_item_id' => $item->id,
            'lab_test_component_id' => $component->id,
        ]);
    });

    $this->actingAs($user)
        ->delete(route('catalog.tests.components.destroy', [
            'test' => $test,
            'component' => $component,
        ]))
        ->assertRedirect(route('catalog.tests.components.index', ['test' => $test]))
        ->assertSessionHasErrors([
            'component' => 'The "Hemoglobin" component cannot be deleted because it already has recorded results. Keep it for historical orders instead.',
        ])
        ->assertSessionMissing('inertia.flash_data.toast');

    TenantContext::run($tenant, function () use ($component, $range): void {
        expect(LabTestComponent::query()->whereKey($component->id)->exists())->toBeTrue()
            ->and(ReferenceRange::query()->whereKey($range->id)->exists())->toBeTrue()
            ->and(AuditLog::query()->count())->toBe(0);
    });
});

test('reference range ages are accepted up to 130 years', function () {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $test = labComponentTest($tenant, labComponentCategory($tenant));

    $this->actingAs($user)
        ->post(route('catalog.tests.components.store', ['test' => $test]), labComponentNumericPayload([
            'reference_ranges' => [labComponentNumericRangePayload([
                'age_min_months' => 0,
                'age_max_months' => ReferenceRange::MAX_AGE_MONTHS,
            ])],
        ]))
        ->assertSessionHasNoErrors();

    $range = TenantContext::run($tenant, fn () => ReferenceRange::query()->sole());

    expect($range->age_min_months)->toBe(0)
        ->and($range->age_max_months)->toBe(1560);
});

test('switching between numeric and text-style input types replaces or requires ranges', function () {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $test = labComponentTest($tenant, labComponentCategory($tenant));
    $routeFor = static fn (LabTestComponent $component): string => route('catalog.tests.components.update', [
        'test' => $test,
        'component' => $component,
    ]);
    $withoutRanges = static function (array $payload): array {
        unset($payload['reference_ranges']);

        return $payload;
    };

    $numeric = labComponentRecord($tenant, $test, ['name' => 'Hemoglobin']);
    labComponentRange($tenant, $numeric);

    $this->actingAs($user)
        ->put($routeFor($numeric), $withoutRanges(labComponentTextPayload()))
        ->assertSessionHasNoErrors();

    $text = labComponentRecord($tenant, $test, [
        'name' => 'Appearance',
        'unit' => null,
        'input_type' => InputType::Text,
        'normal_value' => 'Clear',
    ]);
    $textRange = labComponentRange($tenant, $text, ['low' => null, 'high' => null, 'text_range' => 'Clear']);

    $this->actingAs($user)
        ->put($routeFor($text), $withoutRanges(labComponentNumericPayload()))
        ->assertSessionHasErrors([
            'reference_ranges' => 'A numeric component requires at least one reference range.',
        ]);

    $this->actingAs($user)
        ->put($routeFor($text), $withoutRanges(labComponentSelectPayload(['normal_value' => 'Negative'])))
        ->assertSessionHasNoErrors();

    TenantContext::run($tenant, function () use ($numeric, $text, $textRange): void {
        $nowText = LabTestComponent::query()->with('referenceRanges')->findOrFail($numeric->id);
        $nowSelect = LabTestComponent::query()->with('referenceRanges')->findOrFail($text->id);

        expect($nowText->input_type)->toBe(InputType::Text)
            ->and($nowText->referenceRanges)->toBeEmpty()
            ->and($nowSelect->input_type)->toBe(InputType::Select)
            ->and($nowSelect->referenceRanges->pluck('id')->all())->toBe([$textRange->id]);
    });
});

test('input type and unit are locked once results are recorded', function () {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $test = labComponentTest($tenant, labComponentCategory($tenant));
    $component = labComponentRecord($tenant, $test, ['name' => 'Hemoglobin', 'unit' => 'g/dL']);
    labComponentRange($tenant, $component);
    $route = route('catalog.tests.components.update', ['test' => $test, 'component' => $component]);

    TenantContext::run($tenant, function () use ($test, $component): void {
        $item = OrderItem::factory()->create([
            'lab_test_id' => $test->id,
            'test_code' => $test->code,
            'test_name' => $test->name,
            'price_minor' => $test->price_minor,
        ]);

        Result::factory()->create([
            'order_item_id' => $item->id,
            'lab_test_component_id' => $component->id,
        ]);
    });

    $this->actingAs($user)
        ->get(route('catalog.tests.components.edit', ['test' => $test, 'component' => $component]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('has_results', true));

    $this->actingAs($user)
        ->put($route, labComponentTextPayload())
        ->assertSessionHasErrors([
            'input_type' => 'The input type cannot be changed because this component already has recorded results.',
        ]);

    $this->actingAs($user)
        ->put($route, labComponentNumericPayload(['unit' => 'g/L']))
        ->assertSessionHasErrors([
            'unit' => 'The unit cannot be changed because this component already has recorded results.',
        ]);

    $this->actingAs($user)
        ->put($route, labComponentNumericPayload(['name' => 'Haemoglobin']))
        ->assertSessionHasNoErrors();

    TenantContext::run($tenant, function () use ($component): void {
        $fresh = LabTestComponent::query()->findOrFail($component->id);

        expect($fresh->name)->toBe('Haemoglobin')
            ->and($fresh->input_type)->toBe(InputType::Numeric)
            ->and($fresh->unit)->toBe('g/dL');
    });
});

test('reference range resolver queries persisted ranges when the relation is not loaded', function () {
    $user = labComponentUser(UserRole::Manager);
    $tenant = $user->tenant;
    $category = labComponentCategory($tenant);
    $test = labComponentTest($tenant, $category);
    $component = labComponentRecord($tenant, $test, ['name' => 'Glucose', 'unit' => 'mmol/L']);
    labComponentRange($tenant, $component, [
        'gender' => 'any',
        'low' => '3.9',
        'high' => '5.6',
    ]);
    $femaleRange = labComponentRange($tenant, $component, [
        'gender' => 'female',
        'age_min_months' => 216,
        'low' => '4',
        'high' => '6',
    ]);

    $resolved = TenantContext::run($tenant, function () use ($component) {
        $fresh = LabTestComponent::query()->findOrFail($component->id);

        return app(ReferenceRangeResolver::class)->resolve($fresh, 'female', 360);
    });

    expect($resolved?->id)->toBe($femaleRange->id);
});

test('tenants cannot access or modify another tenants tests or components', function () {
    $user = labComponentUser(UserRole::Manager);
    $ownCategory = labComponentCategory($user->tenant, ['name' => 'Hematology']);
    $ownTest = labComponentTest($user->tenant, $ownCategory, [
        'code' => 'CBC',
        'name' => 'Own Complete Blood Count',
    ]);
    $ownComponent = labComponentRecord($user->tenant, $ownTest, ['name' => 'Own Component']);
    $ownRange = labComponentRange($user->tenant, $ownComponent);
    $secondTest = labComponentTest($user->tenant, $ownCategory, [
        'code' => 'ESR',
        'name' => 'Own ESR',
    ]);
    $secondComponent = labComponentRecord($user->tenant, $secondTest, ['name' => 'Second Component']);

    $otherUser = labComponentUser(UserRole::Manager);
    $otherCategory = labComponentCategory($otherUser->tenant, ['name' => 'Hematology']);
    $otherTest = labComponentTest($otherUser->tenant, $otherCategory, [
        'code' => 'CBC',
        'name' => 'Other Complete Blood Count',
    ]);
    $otherComponent = labComponentRecord($otherUser->tenant, $otherTest, [
        'name' => 'Other Component',
    ]);
    $otherRange = labComponentRange($otherUser->tenant, $otherComponent);

    $payload = labComponentNumericPayload(['name' => 'Hijacked']);

    $this->actingAs($user)
        ->get(route('catalog.tests.components.index', ['test' => $otherTest]))
        ->assertNotFound();

    $this->actingAs($user)
        ->get(route('catalog.tests.components.create', ['test' => $otherTest]))
        ->assertNotFound();

    $this->actingAs($user)
        ->post(route('catalog.tests.components.store', ['test' => $otherTest]), $payload)
        ->assertNotFound();

    $this->actingAs($user)
        ->get(route('catalog.tests.components.edit', [
            'test' => $otherTest,
            'component' => $otherComponent,
        ]))
        ->assertNotFound();

    $this->actingAs($user)
        ->put(route('catalog.tests.components.update', [
            'test' => $otherTest,
            'component' => $otherComponent,
        ]), $payload)
        ->assertNotFound();

    $this->actingAs($user)
        ->delete(route('catalog.tests.components.destroy', [
            'test' => $otherTest,
            'component' => $otherComponent,
        ]))
        ->assertNotFound();

    foreach ([
        ['get', 'edit'],
        ['put', 'update'],
        ['delete', 'destroy'],
    ] as [$method, $action]) {
        $this->actingAs($user)
            ->{$method}(route("catalog.tests.components.$action", [
                'test' => $ownTest,
                'component' => $otherComponent,
            ]), $method === 'put' ? $payload : [])
            ->assertNotFound();

        $this->actingAs($user)
            ->{$method}(route("catalog.tests.components.$action", [
                'test' => $ownTest,
                'component' => $secondComponent,
            ]), $method === 'put' ? $payload : [])
            ->assertNotFound();
    }

    $this->actingAs($user)
        ->get(route('catalog.tests.components.index', ['test' => $ownTest]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('catalog/tests/components/index')
            ->has('components', 1)
            ->where('components.0.id', $ownComponent->id)
        );

    TenantContext::run($user->tenant, function () use ($ownComponent, $ownRange, $secondComponent): void {
        expect(LabTestComponent::query()->count())->toBe(2)
            ->and(LabTestComponent::query()->findOrFail($ownComponent->id)->name)->toBe('Own Component')
            ->and(ReferenceRange::query()->whereKey($ownRange->id)->exists())->toBeTrue()
            ->and(LabTestComponent::query()->findOrFail($secondComponent->id)->name)->toBe('Second Component')
            ->and(AuditLog::query()->count())->toBe(0);
    });

    TenantContext::run($otherUser->tenant, function () use ($otherComponent, $otherRange): void {
        $unchanged = LabTestComponent::query()->findOrFail($otherComponent->id);

        expect(LabTestComponent::query()->count())->toBe(1)
            ->and($unchanged->name)->toBe('Other Component')
            ->and(ReferenceRange::query()->whereKey($otherRange->id)->exists())->toBeTrue()
            ->and(AuditLog::query()->count())->toBe(0);
    });
});

test('roles without catalog permission cannot access component routes', function (UserRole $role) {
    $user = labComponentUser($role);
    $tenant = $user->tenant;
    $category = labComponentCategory($tenant);
    $test = labComponentTest($tenant, $category);
    $component = labComponentRecord($tenant, $test, ['name' => 'Hemoglobin']);
    $range = labComponentRange($tenant, $component);

    $this->actingAs($user)
        ->get(route('catalog.tests.components.index', ['test' => $test]))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('catalog.tests.components.create', ['test' => $test]))
        ->assertForbidden();

    $this->actingAs($user)
        ->post(
            route('catalog.tests.components.store', ['test' => $test]),
            labComponentNumericPayload(['name' => 'Hijacked']),
        )
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('catalog.tests.components.edit', [
            'test' => $test,
            'component' => $component,
        ]))
        ->assertForbidden();

    $this->actingAs($user)
        ->put(route('catalog.tests.components.update', [
            'test' => $test,
            'component' => $component,
        ]), labComponentNumericPayload(['name' => 'Hijacked']))
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('catalog.tests.components.destroy', [
            'test' => $test,
            'component' => $component,
        ]))
        ->assertForbidden();

    TenantContext::run($tenant, function () use ($component, $range): void {
        $unchanged = LabTestComponent::query()->findOrFail($component->id);

        expect(LabTestComponent::query()->count())->toBe(1)
            ->and($unchanged->name)->toBe('Hemoglobin')
            ->and(ReferenceRange::query()->whereKey($range->id)->exists())->toBeTrue()
            ->and(AuditLog::query()->count())->toBe(0);
    });
})->with('users without lab component permission');

test('platform administrators are forbidden from component routes', function () {
    $admin = User::factory()->platformAdmin()->create();
    $tenant = Tenant::factory()->create();
    $category = labComponentCategory($tenant);
    $test = labComponentTest($tenant, $category);
    $component = labComponentRecord($tenant, $test, ['name' => 'Hemoglobin']);
    $range = labComponentRange($tenant, $component);

    $this->actingAs($admin)
        ->get(route('catalog.tests.components.index', ['test' => $test]))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('catalog.tests.components.create', ['test' => $test]))
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(
            route('catalog.tests.components.store', ['test' => $test]),
            labComponentNumericPayload(['name' => 'Hijacked']),
        )
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('catalog.tests.components.edit', [
            'test' => $test,
            'component' => $component,
        ]))
        ->assertForbidden();

    $this->actingAs($admin)
        ->put(route('catalog.tests.components.update', [
            'test' => $test,
            'component' => $component,
        ]), labComponentNumericPayload(['name' => 'Hijacked']))
        ->assertForbidden();

    $this->actingAs($admin)
        ->delete(route('catalog.tests.components.destroy', [
            'test' => $test,
            'component' => $component,
        ]))
        ->assertForbidden();

    TenantContext::run($tenant, function () use ($component, $range): void {
        $unchanged = LabTestComponent::query()->findOrFail($component->id);

        expect(LabTestComponent::query()->count())->toBe(1)
            ->and($unchanged->name)->toBe('Hemoglobin')
            ->and(ReferenceRange::query()->whereKey($range->id)->exists())->toBeTrue()
            ->and(AuditLog::query()->count())->toBe(0);
    });
});

test('guests are redirected to login from component routes', function () {
    $tenant = Tenant::factory()->create();
    $category = labComponentCategory($tenant);
    $test = labComponentTest($tenant, $category);
    $component = labComponentRecord($tenant, $test, ['name' => 'Hemoglobin']);
    $range = labComponentRange($tenant, $component);

    $this->get(route('catalog.tests.components.index', ['test' => $test]))
        ->assertRedirect(route('login'));
    $this->get(route('catalog.tests.components.create', ['test' => $test]))
        ->assertRedirect(route('login'));
    $this->post(
        route('catalog.tests.components.store', ['test' => $test]),
        labComponentNumericPayload(['name' => 'Hijacked']),
    )->assertRedirect(route('login'));
    $this->get(route('catalog.tests.components.edit', [
        'test' => $test,
        'component' => $component,
    ]))->assertRedirect(route('login'));
    $this->put(route('catalog.tests.components.update', [
        'test' => $test,
        'component' => $component,
    ]), labComponentNumericPayload(['name' => 'Hijacked']))->assertRedirect(route('login'));
    $this->delete(route('catalog.tests.components.destroy', [
        'test' => $test,
        'component' => $component,
    ]))->assertRedirect(route('login'));

    TenantContext::run($tenant, function () use ($component, $range): void {
        $unchanged = LabTestComponent::query()->findOrFail($component->id);

        expect(LabTestComponent::query()->count())->toBe(1)
            ->and($unchanged->name)->toBe('Hemoglobin')
            ->and(ReferenceRange::query()->whereKey($range->id)->exists())->toBeTrue()
            ->and(AuditLog::query()->count())->toBe(0);
    });
});
