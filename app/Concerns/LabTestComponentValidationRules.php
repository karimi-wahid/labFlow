<?php

namespace App\Concerns;

use App\Enums\InputType;
use App\Models\LabTestComponent;
use App\Models\ReferenceRange;
use App\Support\Catalog\ReferenceRangeConsistency;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Shared validation and normalization for creating and updating catalog test components.
 *
 * @mixin FormRequest
 */
trait LabTestComponentValidationRules
{
    protected function prepareForValidation(): void
    {
        $normalized = [];

        if ($this->exists('name')) {
            $name = $this->input('name');

            if (is_string($name)) {
                $normalized['name'] = trim($name);
            }
        }

        if ($this->exists('input_type')) {
            $inputType = $this->input('input_type');

            if (is_string($inputType)) {
                $normalized['input_type'] = trim($inputType);
            }
        }

        $inputType = $this->input('input_type');
        $inputType = is_string($inputType) ? trim($inputType) : $inputType;
        $isNumeric = $inputType === InputType::Numeric->value;
        $isSelect = $inputType === InputType::Select->value;

        if ($this->exists('unit')) {
            $normalized['unit'] = $this->normalizeNullableString($this->input('unit'));
        }

        if ($isNumeric) {
            if ($this->exists('normal_value')) {
                $normalized['normal_value'] = null;
            }

            if ($this->exists('options')) {
                $normalized['options'] = null;
            }
        } else {
            if ($this->exists('normal_value')) {
                $normalized['normal_value'] = $this->normalizeNullableString($this->input('normal_value'));
            }

            if ($this->exists('options')) {
                $normalized['options'] = $isSelect
                    ? $this->normalizeOptions($this->input('options'))
                    : null;
            }
        }

        if ($this->exists('sort_order')) {
            $sortOrder = $this->input('sort_order');

            if (is_string($sortOrder)) {
                $sortOrder = trim($sortOrder);
                $normalized['sort_order'] = $sortOrder === '' ? null : $sortOrder;
            } elseif ($sortOrder === null) {
                $normalized['sort_order'] = null;
            }
        }

        if (array_key_exists('reference_ranges', $this->all())) {
            $ranges = $this->input('reference_ranges');

            if ($ranges === null && ! $isNumeric) {
                $normalized['reference_ranges'] = [];
            } elseif (is_array($ranges)) {
                $normalized['reference_ranges'] = $this->normalizeRanges($ranges);
            }
        }

        $this->merge($normalized);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function labTestComponentRules(bool $updating = false): array
    {
        $inputType = $this->input('input_type');
        $inputType = is_string($inputType) ? trim($inputType) : $inputType;
        $isNumeric = $inputType === InputType::Numeric->value;
        $isSelect = $inputType === InputType::Select->value;

        $rangeKindChanges = $this->rangeKindChanges();

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'unit' => $isNumeric
                ? ['required', 'string', 'max:255']
                : ['sometimes', 'nullable', 'string', 'max:255'],
            'input_type' => ['required', 'string', Rule::in(InputType::values())],
            'is_required' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:65535'],
        ];

        if ($inputType === InputType::Text->value) {
            $rules['normal_value'] = ['required', 'string', 'max:255'];
        }

        if ($isSelect) {
            $rules['normal_value'] = ['required', 'string', 'max:255', Rule::in($this->selectOptions())];
            $rules['options'] = ['required', 'array', 'min:1'];
            $rules['options.*'] = ['string', 'max:255', 'distinct:ignore_case'];
        }

        if ($isNumeric) {
            $rules['reference_ranges'] = $updating && ! $rangeKindChanges
                ? ['sometimes', 'array', 'min:1', 'max:'.ReferenceRange::MAX_PER_COMPONENT]
                : ['required', 'array', 'min:1', 'max:'.ReferenceRange::MAX_PER_COMPONENT];
        } else {
            $rules['reference_ranges'] = ['sometimes', 'nullable', 'array', 'max:'.ReferenceRange::MAX_PER_COMPONENT];
        }

        $rules['reference_ranges.*'] = ['array'];
        $rules['reference_ranges.*.gender'] = [
            'required',
            'string',
            Rule::in(ReferenceRange::GENDERS),
        ];
        $rules['reference_ranges.*.age_min_months'] = ['sometimes', 'nullable', 'integer', 'min:0', 'max:'.ReferenceRange::MAX_AGE_MONTHS];
        $rules['reference_ranges.*.age_max_months'] = ['sometimes', 'nullable', 'integer', 'min:0', 'max:'.ReferenceRange::MAX_AGE_MONTHS];

        if ($isNumeric) {
            $bound = $this->decimalBoundRule();

            $rules['reference_ranges.*.low'] = ['required', 'numeric', 'decimal:0,4', $bound];
            $rules['reference_ranges.*.high'] = ['required', 'numeric', 'decimal:0,4', $bound];
            $rules['reference_ranges.*.critical_low'] = ['sometimes', 'nullable', 'numeric', 'decimal:0,4', $bound];
            $rules['reference_ranges.*.critical_high'] = ['sometimes', 'nullable', 'numeric', 'decimal:0,4', $bound];
        } else {
            $rules['reference_ranges.*.text_range'] = ['required', 'string', 'max:255'];
        }

        return $rules;
    }

    /**
     * Validate cross-field range rules once field-level validation passes.
     */
    public function withValidator(Validator $validator): void
    {
        $component = $this->route('component');
        $updating = $component instanceof LabTestComponent;

        $validator->after(function (Validator $validator) use ($updating, $component): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $validated = $validator->validated();
            $inputType = InputType::from((string) $validated['input_type']);
            $isNumeric = $inputType === InputType::Numeric;

            if ($updating
                && $isNumeric
                && ! array_key_exists('reference_ranges', $validated)
                && $component->referenceRanges()->doesntExist()) {
                $validator->errors()->add(
                    'reference_ranges',
                    __('A numeric component requires at least one reference range.'),
                );

                return;
            }

            if (! array_key_exists('reference_ranges', $validated)) {
                return;
            }

            $rawRanges = $validated['reference_ranges'];

            if (! is_array($rawRanges)) {
                return;
            }

            $violations = (new ReferenceRangeConsistency)->violations(
                $this->normalizedReferenceRanges($rawRanges, $inputType),
                $isNumeric,
            );

            foreach ($violations as $violation) {
                $index = $violation['index'];
                $row = $index + 1;

                $field = match ($violation['type']) {
                    'low_not_less_than_high' => 'high',
                    'critical_low_not_less_than_low' => 'critical_low',
                    'critical_high_not_greater_than_high' => 'critical_high',
                    'age_min_after_age_max' => 'age_max_months',
                    'duplicate', 'overlap' => null,
                };

                $message = match ($violation['type']) {
                    'low_not_less_than_high' => __(
                        'Range :row: the high value must be greater than the low value.',
                        ['row' => $row],
                    ),
                    'critical_low_not_less_than_low' => __(
                        'Range :row: the critical low value must be less than the low value.',
                        ['row' => $row],
                    ),
                    'critical_high_not_greater_than_high' => __(
                        'Range :row: the critical high value must be greater than the high value.',
                        ['row' => $row],
                    ),
                    'age_min_after_age_max' => __(
                        'Range :row: the maximum age must be greater than or equal to the minimum age.',
                        ['row' => $row],
                    ),
                    'duplicate' => __(
                        'Range :row duplicates Range :other.',
                        ['row' => $row, 'other' => $violation['other'] + 1],
                    ),
                    'overlap' => __(
                        'Range :row conflicts with Range :other: their age bands overlap for the same gender.',
                        ['row' => $row, 'other' => $violation['other'] + 1],
                    ),
                };

                $key = $field === null
                    ? "reference_ranges.$index"
                    : "reference_ranges.$index.$field";

                $validator->errors()->add($key, $message);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reference_ranges.required' => __('A numeric component requires at least one reference range.'),
            'reference_ranges.min' => __('A numeric component requires at least one reference range.'),
            'reference_ranges.max' => __('A component may have at most :max reference ranges.'),
            'normal_value.in' => __('The :attribute must be one of the options.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('component name'),
            'unit' => __('unit'),
            'input_type' => __('input type'),
            'options' => __('options'),
            'normal_value' => __('normal value'),
            'is_required' => __('required flag'),
            'sort_order' => __('sort order'),
            'reference_ranges' => __('reference ranges'),
            'reference_ranges.*.gender' => __('gender'),
            'reference_ranges.*.age_min_months' => __('minimum age'),
            'reference_ranges.*.age_max_months' => __('maximum age'),
            'reference_ranges.*.low' => __('low value'),
            'reference_ranges.*.high' => __('high value'),
            'reference_ranges.*.critical_low' => __('critical low value'),
            'reference_ranges.*.critical_high' => __('critical high value'),
            'reference_ranges.*.text_range' => __('text range'),
        ];
    }

    /**
     * The validated component payload for the create and update actions.
     *
     * @return array{
     *     name: string,
     *     unit?: string|null,
     *     input_type: InputType,
     *     options: array<int, string>|null,
     *     normal_value: string|null,
     *     is_required?: bool,
     *     sort_order?: int,
     *     reference_ranges?: array<int, array{
     *         gender: string,
     *         age_min_months: int|null,
     *         age_max_months: int|null,
     *         low: string|null,
     *         high: string|null,
     *         critical_low: string|null,
     *         critical_high: string|null,
     *         text_range: string|null,
     *     }>,
     * }
     */
    public function componentAttributes(): array
    {
        $validated = $this->validated();
        $inputType = InputType::from((string) $validated['input_type']);

        $options = null;

        if ($inputType === InputType::Select) {
            $rawOptions = $validated['options'] ?? [];
            $options = array_values(array_map(
                static fn (mixed $option): string => (string) $option,
                is_array($rawOptions) ? $rawOptions : [],
            ));
        }

        $normalValue = $inputType === InputType::Numeric
            ? null
            : (string) ($validated['normal_value'] ?? '');

        $attributes = [
            'name' => (string) $validated['name'],
            'input_type' => $inputType,
            'options' => $options,
            'normal_value' => $normalValue,
        ];

        if ($inputType === InputType::Numeric || array_key_exists('unit', $validated)) {
            $unit = $validated['unit'] ?? null;
            $attributes['unit'] = is_string($unit) ? $unit : null;
        }

        if (array_key_exists('is_required', $validated)) {
            $attributes['is_required'] = (bool) $validated['is_required'];
        }

        if (isset($validated['sort_order'])) {
            $attributes['sort_order'] = (int) $validated['sort_order'];
        }

        if (array_key_exists('reference_ranges', $validated)) {
            $rawRanges = $validated['reference_ranges'];
            $attributes['reference_ranges'] = $this->normalizedReferenceRanges(
                is_array($rawRanges) ? $rawRanges : [],
                $inputType,
            );
        } elseif ($this->rangeKindChanges()) {
            $attributes['reference_ranges'] = [];
        }

        return $attributes;
    }

    /**
     * Whether an update switches between numeric and text-style ranges.
     *
     * Numeric ranges use low/high bounds while text and select ranges use a
     * text range, so the existing rows cannot be kept across that switch.
     */
    private function rangeKindChanges(): bool
    {
        $component = $this->route('component');

        if (! $component instanceof LabTestComponent) {
            return false;
        }

        $inputType = $this->input('input_type');
        $inputType = is_string($inputType) ? trim($inputType) : $inputType;

        return ($component->input_type === InputType::Numeric)
            !== ($inputType === InputType::Numeric->value);
    }

    /**
     * The submitted select options, for checking the normal value against them.
     *
     * @return array<int, string>
     */
    private function selectOptions(): array
    {
        $options = $this->input('options');

        return is_array($options)
            ? array_values(array_filter($options, is_string(...)))
            : [];
    }

    private function decimalBoundRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_int($value) && ! is_float($value) && ! is_string($value)) {
                return;
            }

            $normalized = $this->normalizeDecimal($value);

            if ($normalized === null) {
                return;
            }

            if (bccomp($normalized, '99999999.9999', 4) > 0
                || bccomp($normalized, '-99999999.9999', 4) < 0) {
                $fail(__('The :attribute must be between -99999999.9999 and 99999999.9999.'));
            }
        };
    }

    /**
     * @param  array<int|string, mixed>  $ranges
     * @return array<int|string, mixed>
     */
    private function normalizeRanges(array $ranges): array
    {
        $normalized = [];

        foreach ($ranges as $index => $range) {
            if (! is_array($range)) {
                $normalized[$index] = $range;

                continue;
            }

            $gender = $range['gender'] ?? null;

            if (is_string($gender)) {
                $gender = mb_strtolower(trim($gender));
                $range['gender'] = $gender === '' ? 'any' : $gender;
            } elseif ($gender === null) {
                $range['gender'] = 'any';
            }

            foreach (['age_min_months', 'age_max_months'] as $ageKey) {
                if (! array_key_exists($ageKey, $range)) {
                    continue;
                }

                $age = $range[$ageKey];

                if (is_string($age)) {
                    $age = trim($age);
                    $range[$ageKey] = $age === '' ? null : $age;
                }
            }

            foreach (['low', 'high', 'critical_low', 'critical_high', 'text_range'] as $valueKey) {
                if (array_key_exists($valueKey, $range)) {
                    $range[$valueKey] = $this->normalizeNullableString($range[$valueKey]);
                }
            }

            $normalized[$index] = $range;
        }

        return $normalized;
    }

    private function normalizeOptions(mixed $options): mixed
    {
        if (! is_array($options)) {
            return $options;
        }

        $cleaned = [];

        foreach ($options as $option) {
            if ($option === null) {
                continue;
            }

            if (is_string($option)) {
                $option = trim($option);

                if ($option === '') {
                    continue;
                }
            }

            $cleaned[] = $option;
        }

        return $cleaned;
    }

    private function normalizeNullableString(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * @param  array<int, mixed>  $ranges
     * @return array<int, array{
     *     gender: string,
     *     age_min_months: int|null,
     *     age_max_months: int|null,
     *     low: numeric-string|null,
     *     high: numeric-string|null,
     *     critical_low: numeric-string|null,
     *     critical_high: numeric-string|null,
     *     text_range: string|null,
     * }>
     */
    private function normalizedReferenceRanges(array $ranges, InputType $inputType): array
    {
        $isNumeric = $inputType === InputType::Numeric;
        $normalized = [];

        foreach ($ranges as $range) {
            if (! is_array($range)) {
                continue;
            }

            $gender = $range['gender'] ?? 'any';
            $gender = is_string($gender) ? mb_strtolower(trim($gender)) : 'any';

            if ($gender === '') {
                $gender = 'any';
            }

            $textRange = $this->normalizeNullableString($range['text_range'] ?? null);

            $normalized[] = [
                'gender' => $gender,
                'age_min_months' => isset($range['age_min_months']) ? (int) $range['age_min_months'] : null,
                'age_max_months' => isset($range['age_max_months']) ? (int) $range['age_max_months'] : null,
                'low' => $isNumeric ? $this->normalizeDecimal($range['low'] ?? null) : null,
                'high' => $isNumeric ? $this->normalizeDecimal($range['high'] ?? null) : null,
                'critical_low' => $isNumeric ? $this->normalizeDecimal($range['critical_low'] ?? null) : null,
                'critical_high' => $isNumeric ? $this->normalizeDecimal($range['critical_high'] ?? null) : null,
                'text_range' => $isNumeric || ! is_string($textRange) ? null : $textRange,
            ];
        }

        return $normalized;
    }

    /**
     * @return numeric-string|null
     */
    private function normalizeDecimal(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            $raw = (string) $value;
        } elseif (is_string($value)) {
            $raw = trim($value);

            if ($raw === '') {
                return null;
            }
        } else {
            return null;
        }

        if (! is_numeric($raw) || preg_match('/^[+-]?(?:\d+(?:\.\d*)?|\.\d+)$/', $raw) !== 1) {
            return null;
        }

        return bcadd($raw, '0', 4);
    }
}
