<?php

namespace App\Concerns;

use App\Enums\SampleType;
use App\Models\LabTest;
use App\Models\User;
use App\Rules\MoneyAmount;
use App\Rules\UniqueLabTestCode;
use App\Support\Billing\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Shared validation for creating and updating catalog tests.
 *
 * @mixin FormRequest
 */
trait LabTestValidationRules
{
    protected function prepareForValidation(): void
    {
        $code = $this->input('code');

        if (is_string($code)) {
            $this->merge(['code' => mb_strtoupper(trim($code))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function labTestRules(?int $ignoreLabTestId = null): array
    {
        $user = $this->user();
        $tenantId = $user instanceof User ? $user->tenant_id : null;

        return [
            'code' => [
                'required',
                'string',
                'max:'.LabTest::MAX_CODE_LENGTH,
                'regex:/^[A-Z0-9][A-Z0-9_.-]*$/',
                new UniqueLabTestCode($ignoreLabTestId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'test_category_id' => [
                'required',
                'integer',
                Rule::exists('test_categories', 'id')
                    ->where(static fn (Builder $query): Builder => $query->where('tenant_id', $tenantId ?? 0)),
            ],
            'sample_type' => ['required', 'string', Rule::in(SampleType::values())],
            'method' => ['sometimes', 'nullable', 'string', 'max:255'],
            'price' => ['required', new MoneyAmount(maxMinor: LabTest::MAX_PRICE_MINOR)],
            'turnaround_hours' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:65535'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => __('The :attribute may only contain letters, numbers, dots, dashes and underscores, and must start with a letter or number.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => __('test code'),
            'name' => __('test name'),
            'test_category_id' => __('category'),
            'sample_type' => __('sample type'),
            'method' => __('method'),
            'price' => __('price'),
            'turnaround_hours' => __('turnaround hours'),
            'is_active' => __('active flag'),
            'sort_order' => __('sort order'),
        ];
    }

    /**
     * The validated attributes to write. Omitted optional fields stay omitted
     * so an update leaves them unchanged; a new test falls back to action defaults.
     *
     * @return array{
     *     code: string,
     *     name: string,
     *     test_category_id: int,
     *     sample_type: SampleType,
     *     price_minor: int,
     *     method?: string|null,
     *     turnaround_hours?: int|null,
     *     is_active?: bool,
     *     sort_order?: int,
     * }
     */
    public function testAttributes(): array
    {
        $validated = $this->validated();
        $price = $validated['price'];

        if (! is_string($price) && ! is_int($price) && ! is_float($price)) {
            throw new InvalidArgumentException('Validated price must be an AFN amount.');
        }

        $attributes = [
            'code' => mb_strtoupper((string) $validated['code']),
            'name' => (string) $validated['name'],
            'test_category_id' => (int) $validated['test_category_id'],
            'sample_type' => SampleType::from((string) $validated['sample_type']),
            'price_minor' => Money::toMinor($price),
        ];

        if (array_key_exists('method', $validated)) {
            $method = $validated['method'];
            $attributes['method'] = is_string($method) && trim($method) !== ''
                ? trim($method)
                : null;
        }

        if (array_key_exists('turnaround_hours', $validated)) {
            $turnaroundHours = $validated['turnaround_hours'];
            $attributes['turnaround_hours'] = $turnaroundHours === null
                ? null
                : (int) $turnaroundHours;
        }

        if (array_key_exists('is_active', $validated)) {
            $attributes['is_active'] = $this->boolean('is_active');
        }

        if (isset($validated['sort_order'])) {
            $attributes['sort_order'] = (int) $validated['sort_order'];
        }

        return $attributes;
    }
}
