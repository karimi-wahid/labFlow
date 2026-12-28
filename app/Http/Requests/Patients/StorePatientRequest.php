<?php

namespace App\Http\Requests\Patients;

use App\Concerns\PatientValidationRules;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePatientRequest extends FormRequest
{
    use PatientValidationRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User
            && $user->can('create', Patient::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->patientRules(),
            'confirm_duplicate' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Whether the user chose to register the patient despite a duplicate phone warning.
     */
    public function shouldConfirmDuplicate(): bool
    {
        return $this->boolean('confirm_duplicate');
    }
}
