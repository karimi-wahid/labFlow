<?php

namespace App\Http\Controllers\Catalog;

use App\Actions\Catalog\CreateTestCategory;
use App\Actions\Catalog\DeleteTestCategory;
use App\Actions\Catalog\UpdateTestCategory;
use App\Exceptions\Domain\TestCategoryHasTestsException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\StoreTestCategoryRequest;
use App\Http\Requests\Catalog\UpdateTestCategoryRequest;
use App\Models\TestCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TestCategoryController extends Controller
{
    /**
     * List the active tenant's test categories in display order.
     */
    public function index(): Response
    {
        Gate::authorize('viewAny', TestCategory::class);

        $categories = TestCategory::query()
            ->withCount('labTests')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(static fn (TestCategory $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'sort_order' => $category->sort_order,
                'is_active' => $category->is_active,
                'tests_count' => (int) $category->getAttribute('lab_tests_count'),
            ])
            ->values()
            ->all();

        return Inertia::render('catalog/categories/index', [
            'categories' => $categories,
        ]);
    }

    /**
     * Show the form for creating a test category.
     */
    public function create(): Response
    {
        Gate::authorize('create', TestCategory::class);

        return Inertia::render('catalog/categories/create');
    }

    /**
     * Store a newly created test category.
     */
    public function store(
        StoreTestCategoryRequest $request,
        CreateTestCategory $createTestCategory,
    ): RedirectResponse {
        $createTestCategory->handle($request->categoryAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category created.')]);

        return to_route('catalog.categories.index');
    }

    /**
     * Show the form for editing the given test category.
     */
    public function edit(TestCategory $category): Response
    {
        Gate::authorize('update', $category);

        return Inertia::render('catalog/categories/edit', [
            'category' => [
                'id' => $category->id,
                'name' => $category->name,
                'sort_order' => $category->sort_order,
                'is_active' => $category->is_active,
                'tests_count' => $category->labTests()->count(),
            ],
        ]);
    }

    /**
     * Update the given test category.
     */
    public function update(
        UpdateTestCategoryRequest $request,
        TestCategory $category,
        UpdateTestCategory $updateTestCategory,
    ): RedirectResponse {
        $updateTestCategory->handle($category, $request->categoryAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category updated.')]);

        return to_route('catalog.categories.index');
    }

    /**
     * Delete the given test category when it has no tests.
     */
    public function destroy(
        TestCategory $category,
        DeleteTestCategory $deleteTestCategory,
    ): RedirectResponse {
        Gate::authorize('delete', $category);

        try {
            $deleteTestCategory->handle($category);
        } catch (TestCategoryHasTestsException $exception) {
            return to_route('catalog.categories.index')
                ->withErrors(['category' => $exception->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category deleted.')]);

        return to_route('catalog.categories.index');
    }
}
