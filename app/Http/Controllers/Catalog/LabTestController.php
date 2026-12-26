<?php

namespace App\Http\Controllers\Catalog;

use App\Actions\Catalog\ApplyStarterCatalog;
use App\Actions\Catalog\CreateLabTest;
use App\Actions\Catalog\UpdateLabTest;
use App\Enums\SampleType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\StoreLabTestRequest;
use App\Http\Requests\Catalog\UpdateLabTestRequest;
use App\Models\LabTest;
use App\Models\Tenant;
use App\Models\TestCategory;
use App\Models\User;
use App\Support\Catalog\LabTestPayload;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LabTestController extends Controller
{
    /**
     * List the active tenant's catalog tests with search, category and status filters.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', LabTest::class);

        $search = trim((string) $request->string('search'));
        $categoryInput = $request->query('category');
        $categoryId = is_scalar($categoryInput) && ctype_digit((string) $categoryInput)
            ? (int) $categoryInput
            : null;
        $status = $request->query('status');
        $status = is_string($status) && in_array($status, ['active', 'inactive'], true)
            ? $status
            : '';

        $tests = LabTest::query()
            ->with('category')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $needle = '%'.$this->escapeLike(mb_strtolower($search)).'%';

                $query->where(function (Builder $query) use ($needle): void {
                    $query->whereRaw("LOWER(code) LIKE ? ESCAPE '!'", [$needle])
                        ->orWhereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$needle]);
                });
            })
            ->when($categoryId !== null, fn (Builder $query): Builder => $query->where('test_category_id', $categoryId))
            ->when($status !== '', fn (Builder $query): Builder => $query->where('is_active', $status === 'active'))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString()
            ->through(LabTestPayload::from(...));

        return Inertia::render('catalog/tests/index', [
            'tests' => $tests,
            'categories' => $this->categoryOptions(),
            'filters' => [
                'search' => $search,
                'category' => $categoryId === null ? '' : (string) $categoryId,
                'status' => $status,
            ],
            'has_tests' => LabTest::query()->exists(),
        ]);
    }

    /**
     * Show the form for creating a catalog test.
     */
    public function create(): Response
    {
        Gate::authorize('create', LabTest::class);

        return Inertia::render('catalog/tests/create', [
            'categories' => $this->categoryOptions(),
            'sample_types' => $this->sampleTypeOptions(),
        ]);
    }

    /**
     * Store a newly created catalog test.
     */
    public function store(
        StoreLabTestRequest $request,
        CreateLabTest $createLabTest,
    ): RedirectResponse {
        $createLabTest->handle($request->testAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Test created.')]);

        return to_route('catalog.tests.index');
    }

    /**
     * Show the form for editing the given catalog test.
     */
    public function edit(LabTest $test): Response
    {
        Gate::authorize('update', $test);

        return Inertia::render('catalog/tests/edit', [
            'test' => LabTestPayload::from($test),
            'categories' => $this->categoryOptions(),
            'sample_types' => $this->sampleTypeOptions(),
        ]);
    }

    /**
     * Update the given catalog test.
     */
    public function update(
        UpdateLabTestRequest $request,
        LabTest $test,
        UpdateLabTest $updateLabTest,
    ): RedirectResponse {
        $updateLabTest->handle($test, $request->testAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Test updated.')]);

        return to_route('catalog.tests.index');
    }

    /**
     * Deactivate a catalog test so it is hidden from new orders.
     */
    public function deactivate(
        LabTest $test,
        UpdateLabTest $updateLabTest,
    ): RedirectResponse {
        Gate::authorize('update', $test);

        $updateLabTest->deactivate($test);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Test deactivated.')]);

        return to_route('catalog.tests.index');
    }

    /**
     * Reactivate a catalog test so it is available to new orders again.
     */
    public function activate(
        LabTest $test,
        UpdateLabTest $updateLabTest,
    ): RedirectResponse {
        Gate::authorize('update', $test);

        $updateLabTest->activate($test);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Test reactivated.')]);

        return to_route('catalog.tests.index');
    }

    /**
     * Load the starter catalog into the active tenant's empty catalog.
     *
     * Onboarding and the seeders apply it through the action directly; this
     * screen action only runs while the laboratory has no tests at all.
     */
    public function applyStarterCatalog(
        Request $request,
        TenantContext $tenantContext,
        ApplyStarterCatalog $applyStarterCatalog,
    ): RedirectResponse {
        Gate::authorize('create', LabTest::class);

        $tenant = $tenantContext->tenant();

        if (! $tenant instanceof Tenant) {
            abort(403);
        }

        if (LabTest::query()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('The starter catalog can only be loaded into an empty catalog.'),
            ]);

            return to_route('catalog.tests.index');
        }

        $user = $request->user();
        $addedCodes = $applyStarterCatalog->handle($tenant, $user instanceof User ? $user : null);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $addedCodes === []
                ? __('Every starter test is already in the catalog.')
                : trans_choice('Added :count test from the starter catalog.|Added :count tests from the starter catalog.', count($addedCodes)),
        ]);

        return to_route('catalog.tests.index');
    }

    /**
     * @return array<int, array{id: int, name: string, is_active: bool}>
     */
    private function categoryOptions(): array
    {
        return TestCategory::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(static fn (TestCategory $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'is_active' => $category->is_active,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function sampleTypeOptions(): array
    {
        return array_map(
            static fn (SampleType $sampleType): array => [
                'value' => $sampleType->value,
                'label' => $sampleType->label(),
            ],
            SampleType::cases(),
        );
    }

    /**
     * Escape LIKE wildcards so a search for "URINE_RE" matches only that text.
     *
     * "!" is used as the escape character because it needs no quoting in
     * SQLite, MySQL or PostgreSQL string literals.
     */
    private function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}
