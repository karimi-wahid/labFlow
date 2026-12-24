<?php

namespace App\Http\Requests\Catalog;

use App\Concerns\TestCategoryValidationRules;
use App\Models\TestCategory;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTestCategoryRequest extends FormRequest
{
    use TestCategoryValidationRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $category = $this->route('category');

        return $user instanceof User
            && $category instanceof TestCategory
            && $user->can('update', $category);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $category = $this->route('category');
        $ignoreCategoryId = $category instanceof TestCategory
            ? (int) $category->getKey()
            : null;

        return $this->testCategoryRules($ignoreCategoryId);
    }
}
