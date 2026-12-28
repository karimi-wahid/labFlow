<?php

namespace App\Concerns;

use App\Enums\Gender;
use App\Support\Patients\PatientAge;
use App\Support\Patients\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Shared validation for registering a patient.
 *
 * @mixin FormRequest
 */
trait PatientValidationRules
{
    /**
     * Oldest age, in whole years, a patient can be registered with.
     */
    private const int MAX_AGE_YEARS = 120;

    protected function prepareForValidation(): void
    {
        $fullName = $this->input('full_name');

        if (is_string($fullName)) {
            $this->merge(['full_name' => trim($fullName)]);
        }

        $phone = $this->input('phone');

        if (is_string($phone)) {
            $trimmed = trim($phone);
            $normalized = PhoneNumber::normalize($trimmed);

            $this->merge(['phone' => $normalized ?? $trimmed]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function patientRules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', $this->phoneNumberRule()],
            'gender' => ['required', 'string', Rule::in(Gender::values())],
            'age_years' => ['required', 'integer', 'min:0', 'max:'.self::MAX_AGE_YEARS],
            'age_months' => [
                'nullable',
                Rule::requiredIf(fn (): bool => $this->isInfantWithoutDateOfBirth()),
                'integer',
                'min:0',
                'max:11',
            ],
            'date_of_birth' => [
                'nullable',
                'date_format:Y-m-d',
                'before_or_equal:today',
                'after_or_equal:'.today()->subYears(self::MAX_AGE_YEARS + 1)->addDay()->toDateString(),
            ],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Check that the age matches the date of birth once field-level validation passes.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $dateOfBirth = $this->nullableString($this->input('date_of_birth'));

            if ($dateOfBirth !== null) {
                $ageFromDateOfBirth = PatientAge::fromDateOfBirth(
                    Carbon::createFromFormat('Y-m-d', $dateOfBirth),
                );

                if ((int) $this->input('age_years') !== $ageFromDateOfBirth) {
                    $validator->errors()->add(
                        'age_years',
                        trans_choice(
                            'The age does not match the date of birth, which gives :count year.|The age does not match the date of birth, which gives :count years.',
                            $ageFromDateOfBirth,
                        ),
                    );
                }

                return;
            }

            if ($this->isInfantWithoutDateOfBirth() || ! $this->filled('age_months')) {
                return;
            }

            $validator->errors()->add(
                'age_months',
                __('The age in months field is only for patients under one year.'),
            );
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_of_birth.date_format' => __('The date of birth must be a valid date.'),
            'date_of_birth.after_or_equal' => __('The date of birth cannot be more than :years years ago.', ['years' => self::MAX_AGE_YEARS]),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'full_name' => __('full name'),
            'phone' => __('phone'),
            'gender' => __('gender'),
            'age_years' => __('age'),
            'age_months' => __('age in months'),
            'date_of_birth' => __('date of birth'),
            'address' => __('address'),
            'notes' => __('notes'),
        ];
    }

    /**
     * The validated attributes to register the patient with.
     *
     * @return array{
     *     full_name: string,
     *     phone: string,
     *     gender: string,
     *     age_years: int,
     *     age_months: int|null,
     *     date_of_birth: string|null,
     *     address: string|null,
     *     notes: string|null,
     * }
     */
    public function patientAttributes(): array
    {
        $validated = $this->validated();
        $ageYears = (int) $validated['age_years'];
        $dateOfBirth = $this->nullableString($validated['date_of_birth'] ?? null);

        return [
            'full_name' => (string) $validated['full_name'],
            'phone' => (string) $validated['phone'],
            'gender' => (string) $validated['gender'],
            'age_years' => $ageYears,
            'age_months' => $ageYears === 0 && $dateOfBirth === null
                ? (int) $validated['age_months']
                : null,
            'date_of_birth' => $dateOfBirth,
            'address' => $this->nullableString($validated['address'] ?? null),
            'notes' => $this->nullableString($validated['notes'] ?? null),
        ];
    }

    /**
     * Accept only numbers that normalize to themselves, so every stored number is valid E.164.
     */
    private function phoneNumberRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || PhoneNumber::normalize($value) !== $value) {
                $fail(__('Enter a valid phone number, for example 070 000 0001 or +93 70 000 0001.'));
            }
        };
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function isInfantWithoutDateOfBirth(): bool
    {
        $ageYears = $this->input('age_years');

        return is_scalar($ageYears)
            && (string) $ageYears === '0'
            && $this->nullableString($this->input('date_of_birth')) === null;
    }
}
