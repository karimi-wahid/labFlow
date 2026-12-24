<?php

namespace App\Concerns;

use App\Rules\UniqueTestCategoryName;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Shared validation for creating and updating test categories.
 *
 * @mixin FormRequest
 */
trait TestCategoryValidationRules
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function testCategoryRules(?int $ignoreCategoryId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255', new UniqueTestCategoryName($ignoreCategoryId)],
            'sort_order' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('category name'),
            'sort_order' => __('sort order'),
            'is_active' => __('active flag'),
        ];
    }

    /**
     * The validated fields to write. A blank sort order is left out, so a new
     * category gets the default and an existing one keeps its current value.
     *
     * @return array{name: string, sort_order?: int, is_active?: bool}
     */
    public function categoryAttributes(): array
    {
        $validated = $this->validated();
        $attributes = ['name' => (string) $validated['name']];

        if (isset($validated['sort_order'])) {
            $attributes['sort_order'] = (int) $validated['sort_order'];
        }

        if (array_key_exists('is_active', $validated)) {
            $attributes['is_active'] = $this->boolean('is_active');
        }

        return $attributes;
    }
}
