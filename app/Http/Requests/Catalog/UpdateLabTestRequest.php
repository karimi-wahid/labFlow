<?php

namespace App\Http\Requests\Catalog;

use App\Concerns\LabTestValidationRules;
use App\Models\LabTest;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLabTestRequest extends FormRequest
{
    use LabTestValidationRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $labTest = $this->route('test');

        return $user instanceof User
            && $labTest instanceof LabTest
            && $user->can('update', $labTest);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $labTest = $this->route('test');
        $ignoreLabTestId = $labTest instanceof LabTest
            ? (int) $labTest->getKey()
            : null;

        return $this->labTestRules($ignoreLabTestId);
    }
}
