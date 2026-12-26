import { Link, useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import LabTestComponentController from '@/actions/App/Http/Controllers/Catalog/LabTestComponentController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index } from '@/routes/catalog/tests/components';
import type {
    GenderOption,
    InputType,
    InputTypeOption,
    LabTest,
    LabTestComponent,
    ReferenceRangeGender,
} from '@/types';

type Props = {
    test: LabTest;
    component?: LabTestComponent;
    input_types: InputTypeOption[];
    genders: GenderOption[];
    hasResults?: boolean;
};

type RangeRow = {
    gender: ReferenceRangeGender;
    age_min_months: string;
    age_max_months: string;
    low: string;
    high: string;
    critical_low: string;
    critical_high: string;
    text_range: string;
};

function emptyRange(): RangeRow {
    return {
        gender: 'any',
        age_min_months: '',
        age_max_months: '',
        low: '',
        high: '',
        critical_low: '',
        critical_high: '',
        text_range: '',
    };
}

function toRangeRows(component?: LabTestComponent): RangeRow[] {
    return (component?.reference_ranges ?? []).map((range) => ({
        gender: range.gender,
        age_min_months:
            range.age_min_months === null ? '' : String(range.age_min_months),
        age_max_months:
            range.age_max_months === null ? '' : String(range.age_max_months),
        low: range.low ?? '',
        high: range.high ?? '',
        critical_low: range.critical_low ?? '',
        critical_high: range.critical_high ?? '',
        text_range: range.text_range ?? '',
    }));
}

export default function LabTestComponentForm({
    test,
    component,
    input_types,
    genders,
    hasResults = false,
}: Props) {
    const form = useForm({
        name: component?.name ?? '',
        unit: component?.unit ?? '',
        input_type: component?.input_type ?? ('' as InputType | ''),
        options: component?.options ?? [],
        normal_value: component?.normal_value ?? '',
        is_required: component?.is_required ?? true,
        sort_order: String(component?.sort_order ?? 0),
        reference_ranges: toRangeRows(component),
    });

    const isEditing = component !== undefined;
    const inputType = form.data.input_type;
    const isNumeric = inputType === 'numeric';
    const isSelect = inputType === 'select';
    const showsNormalValue = inputType === 'text' || isSelect;
    const normalValueChoices = [
        ...new Set(
            form.data.options
                .map((option) => option.trim())
                .filter((option) => option !== ''),
        ),
    ];

    function handleInputTypeChange(value: string): void {
        const nextType = value as InputType;

        form.setData((data) => ({
            ...data,
            input_type: nextType,
            options:
                nextType === 'select'
                    ? data.options.length > 0
                        ? data.options
                        : ['']
                    : [],
            normal_value: nextType === 'numeric' ? '' : data.normal_value,
            reference_ranges:
                nextType === 'numeric' && data.reference_ranges.length === 0
                    ? [emptyRange()]
                    : data.reference_ranges,
        }));
        form.clearErrors();
    }

    function addOption(): void {
        form.setData('options', [...form.data.options, '']);
    }

    function updateOption(index: number, value: string): void {
        form.setData((data) => ({
            ...data,
            options: data.options.map((option, optionIndex) =>
                optionIndex === index ? value : option,
            ),
            normal_value:
                data.options[index]?.trim() === data.normal_value
                    ? value.trim()
                    : data.normal_value,
        }));
    }

    function removeOption(index: number): void {
        form.setData((data) => ({
            ...data,
            options: data.options.filter(
                (_, optionIndex) => optionIndex !== index,
            ),
            normal_value:
                data.options[index]?.trim() === data.normal_value
                    ? ''
                    : data.normal_value,
        }));
    }

    function addRange(): void {
        form.setData('reference_ranges', [
            ...form.data.reference_ranges,
            emptyRange(),
        ]);
    }

    function updateRange(index: number, changes: Partial<RangeRow>): void {
        form.setData(
            'reference_ranges',
            form.data.reference_ranges.map((range, rangeIndex) =>
                rangeIndex === index ? { ...range, ...changes } : range,
            ),
        );
    }

    function removeRange(index: number): void {
        form.setData(
            'reference_ranges',
            form.data.reference_ranges.filter(
                (_, rangeIndex) => rangeIndex !== index,
            ),
        );
    }

    function handleSubmit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        if (component) {
            form.put(
                LabTestComponentController.update.url({
                    test: test.id,
                    component: component.id,
                }),
                { preserveScroll: true },
            );
        } else {
            form.post(LabTestComponentController.store.url({ test: test.id }), {
                preserveScroll: true,
            });
        }
    }

    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title={isEditing ? 'Edit component' : 'New component'}
                description={
                    component
                        ? `Update ${component.name} for ${test.code} ${test.name}.`
                        : `Add an analyte to ${test.code} ${test.name}.`
                }
            />

            <form onSubmit={handleSubmit} className="space-y-6">
                <div className="grid gap-6 md:grid-cols-2">
                    <div className="grid gap-2">
                        <Label htmlFor="name">Name</Label>

                        <Input
                            id="name"
                            name="name"
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                            className="mt-1 block w-full"
                            placeholder="e.g. Hemoglobin"
                            autoComplete="off"
                            maxLength={255}
                            required
                            autoFocus
                        />

                        <InputError
                            className="mt-2"
                            message={form.errors.name}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="input_type">Input type</Label>

                        <Select
                            value={form.data.input_type}
                            onValueChange={handleInputTypeChange}
                            disabled={hasResults}
                        >
                            <SelectTrigger
                                id="input_type"
                                className="mt-1 w-full"
                            >
                                <SelectValue placeholder="Select an input type" />
                            </SelectTrigger>

                            <SelectContent>
                                {input_types.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        {hasResults && (
                            <p className="text-sm text-muted-foreground">
                                Locked because results have been recorded for
                                this component.
                            </p>
                        )}

                        <InputError
                            className="mt-2"
                            message={form.errors.input_type}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="unit">Unit</Label>

                        <Input
                            id="unit"
                            name="unit"
                            value={form.data.unit}
                            onChange={(event) =>
                                form.setData('unit', event.target.value)
                            }
                            className="mt-1 block w-full"
                            placeholder="e.g. g/dL"
                            autoComplete="off"
                            maxLength={255}
                            required={isNumeric}
                            disabled={hasResults}
                        />

                        <p className="text-sm text-muted-foreground">
                            {hasResults
                                ? 'Locked because results have been recorded for this component.'
                                : isNumeric
                                  ? 'Required for numeric components.'
                                  : 'Optional for text and select components.'}
                        </p>

                        <InputError
                            className="mt-2"
                            message={form.errors.unit}
                        />
                    </div>

                    {showsNormalValue && (
                        <div className="grid gap-2">
                            <Label htmlFor="normal_value">Normal value</Label>

                            {isSelect ? (
                                <Select
                                    value={form.data.normal_value}
                                    onValueChange={(value) =>
                                        form.setData('normal_value', value)
                                    }
                                    disabled={normalValueChoices.length === 0}
                                >
                                    <SelectTrigger
                                        id="normal_value"
                                        className="mt-1 w-full"
                                    >
                                        <SelectValue placeholder="Select the normal option" />
                                    </SelectTrigger>

                                    <SelectContent>
                                        {normalValueChoices.map((option) => (
                                            <SelectItem
                                                key={option}
                                                value={option}
                                            >
                                                {option}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            ) : (
                                <Input
                                    id="normal_value"
                                    name="normal_value"
                                    value={form.data.normal_value}
                                    onChange={(event) =>
                                        form.setData(
                                            'normal_value',
                                            event.target.value,
                                        )
                                    }
                                    className="mt-1 block w-full"
                                    placeholder="e.g. Negative"
                                    autoComplete="off"
                                    maxLength={255}
                                    required
                                />
                            )}

                            <p className="text-sm text-muted-foreground">
                                The expected text or option for a normal result.
                            </p>

                            <InputError
                                className="mt-2"
                                message={form.errors.normal_value}
                            />
                        </div>
                    )}

                    <div className="grid gap-2">
                        <Label htmlFor="sort_order">Sort order</Label>

                        <Input
                            id="sort_order"
                            name="sort_order"
                            type="number"
                            min={0}
                            max={65535}
                            value={form.data.sort_order}
                            onChange={(event) =>
                                form.setData('sort_order', event.target.value)
                            }
                            className="mt-1 block w-full max-w-40"
                        />

                        <p className="text-sm text-muted-foreground">
                            Lower numbers appear first on result entry forms.
                        </p>

                        <InputError
                            className="mt-2"
                            message={form.errors.sort_order}
                        />
                    </div>
                </div>

                {isSelect && (
                    <div className="grid gap-2 border-t pt-6">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <Label>Options</Label>

                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={addOption}
                                data-test="add-option-button"
                            >
                                <Plus />
                                Add option
                            </Button>
                        </div>

                        <p className="text-sm text-muted-foreground">
                            Choices shown to staff when entering a select
                            result.
                        </p>

                        <InputError
                            className="mt-2"
                            message={form.errors.options}
                        />

                        {form.data.options.length === 0 ? (
                            <p className="rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                                No options yet. Add at least one option.
                            </p>
                        ) : (
                            <div className="space-y-2">
                                {form.data.options.map((option, index) => (
                                    <div
                                        key={index}
                                        className="flex items-start gap-2"
                                    >
                                        <div className="grid flex-1 gap-1">
                                            <Input
                                                aria-label={`Option ${index + 1}`}
                                                value={option}
                                                onChange={(event) =>
                                                    updateOption(
                                                        index,
                                                        event.target.value,
                                                    )
                                                }
                                                placeholder={`Option ${index + 1}`}
                                                maxLength={255}
                                                required
                                            />

                                            <InputError
                                                message={
                                                    form.errors[
                                                        `options.${index}`
                                                    ]
                                                }
                                            />
                                        </div>

                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            onClick={() => removeOption(index)}
                                            aria-label={`Remove option ${index + 1}`}
                                            data-test={`remove-option-${index}`}
                                        >
                                            <Trash2 />
                                        </Button>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>
                )}

                <div className="grid gap-2 border-t pt-6">
                    <div className="flex items-center gap-2">
                        <Checkbox
                            id="is_required"
                            checked={form.data.is_required}
                            onCheckedChange={(checked) =>
                                form.setData('is_required', checked === true)
                            }
                        />
                        <Label htmlFor="is_required">Required</Label>
                    </div>

                    <p className="text-sm text-muted-foreground">
                        Required components must be entered before results can
                        be submitted.
                    </p>

                    <InputError
                        className="mt-2"
                        message={form.errors.is_required}
                    />
                </div>

                <div className="space-y-4 border-t pt-6">
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 className="text-base font-medium">
                                Reference ranges
                            </h3>

                            <p className="text-sm text-muted-foreground">
                                {isNumeric
                                    ? 'Add at least one range. The most specific match by gender and age is used.'
                                    : 'Optional ranges describe expected text results by gender and age.'}
                            </p>
                        </div>

                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={addRange}
                            disabled={inputType === ''}
                            data-test="add-range-button"
                        >
                            <Plus />
                            Add range
                        </Button>
                    </div>

                    <InputError
                        className="mt-2"
                        message={form.errors.reference_ranges}
                    />

                    {inputType === '' ? (
                        <div className="rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                            Choose an input type to configure reference ranges.
                        </div>
                    ) : form.data.reference_ranges.length === 0 ? (
                        <div className="rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                            {isNumeric
                                ? 'No reference ranges yet. A numeric component needs at least one range.'
                                : 'No reference ranges yet. Add one if this component needs expected text ranges.'}
                        </div>
                    ) : (
                        <div className="space-y-4">
                            {form.data.reference_ranges.map((range, index) => (
                                <div
                                    key={index}
                                    className="rounded-lg border p-4"
                                    data-test={`reference-range-${index}`}
                                >
                                    <div className="mb-3 flex items-center justify-between gap-2">
                                        <p className="text-sm font-medium">
                                            Range {index + 1}
                                        </p>

                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onClick={() => removeRange(index)}
                                            data-test={`remove-range-${index}`}
                                        >
                                            <Trash2 />
                                            Remove
                                        </Button>
                                    </div>

                                    <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                                        <div className="grid gap-2">
                                            <Label
                                                htmlFor={`range-${index}-gender`}
                                            >
                                                Gender
                                            </Label>

                                            <Select
                                                value={range.gender}
                                                onValueChange={(value) =>
                                                    updateRange(index, {
                                                        gender: value as ReferenceRangeGender,
                                                    })
                                                }
                                            >
                                                <SelectTrigger
                                                    id={`range-${index}-gender`}
                                                    className="w-full"
                                                >
                                                    <SelectValue />
                                                </SelectTrigger>

                                                <SelectContent>
                                                    {genders.map((gender) => (
                                                        <SelectItem
                                                            key={gender.value}
                                                            value={gender.value}
                                                        >
                                                            {gender.label}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>

                                            <InputError
                                                message={
                                                    form.errors[
                                                        `reference_ranges.${index}.gender`
                                                    ]
                                                }
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label
                                                htmlFor={`range-${index}-age-min`}
                                            >
                                                Minimum age (months)
                                            </Label>

                                            <Input
                                                id={`range-${index}-age-min`}
                                                type="number"
                                                min={0}
                                                max={1560}
                                                value={range.age_min_months}
                                                onChange={(event) =>
                                                    updateRange(index, {
                                                        age_min_months:
                                                            event.target.value,
                                                    })
                                                }
                                                placeholder="No minimum"
                                            />

                                            <InputError
                                                message={
                                                    form.errors[
                                                        `reference_ranges.${index}.age_min_months`
                                                    ]
                                                }
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label
                                                htmlFor={`range-${index}-age-max`}
                                            >
                                                Maximum age (months)
                                            </Label>

                                            <Input
                                                id={`range-${index}-age-max`}
                                                type="number"
                                                min={0}
                                                max={1560}
                                                value={range.age_max_months}
                                                onChange={(event) =>
                                                    updateRange(index, {
                                                        age_max_months:
                                                            event.target.value,
                                                    })
                                                }
                                                placeholder="No maximum"
                                            />

                                            <InputError
                                                message={
                                                    form.errors[
                                                        `reference_ranges.${index}.age_max_months`
                                                    ]
                                                }
                                            />
                                        </div>

                                        {isNumeric ? (
                                            <>
                                                <div className="grid gap-2">
                                                    <Label
                                                        htmlFor={`range-${index}-low`}
                                                    >
                                                        Low
                                                    </Label>

                                                    <Input
                                                        id={`range-${index}-low`}
                                                        type="number"
                                                        inputMode="decimal"
                                                        step="any"
                                                        value={range.low}
                                                        onChange={(event) =>
                                                            updateRange(index, {
                                                                low: event
                                                                    .target
                                                                    .value,
                                                            })
                                                        }
                                                        placeholder="e.g. 12"
                                                        required
                                                    />

                                                    <InputError
                                                        message={
                                                            form.errors[
                                                                `reference_ranges.${index}.low`
                                                            ]
                                                        }
                                                    />
                                                </div>

                                                <div className="grid gap-2">
                                                    <Label
                                                        htmlFor={`range-${index}-high`}
                                                    >
                                                        High
                                                    </Label>

                                                    <Input
                                                        id={`range-${index}-high`}
                                                        type="number"
                                                        inputMode="decimal"
                                                        step="any"
                                                        value={range.high}
                                                        onChange={(event) =>
                                                            updateRange(index, {
                                                                high: event
                                                                    .target
                                                                    .value,
                                                            })
                                                        }
                                                        placeholder="e.g. 17.5"
                                                        required
                                                    />

                                                    <InputError
                                                        message={
                                                            form.errors[
                                                                `reference_ranges.${index}.high`
                                                            ]
                                                        }
                                                    />
                                                </div>

                                                <div className="grid gap-2">
                                                    <Label
                                                        htmlFor={`range-${index}-critical-low`}
                                                    >
                                                        Critical low
                                                    </Label>

                                                    <Input
                                                        id={`range-${index}-critical-low`}
                                                        type="number"
                                                        inputMode="decimal"
                                                        step="any"
                                                        value={
                                                            range.critical_low
                                                        }
                                                        onChange={(event) =>
                                                            updateRange(index, {
                                                                critical_low:
                                                                    event.target
                                                                        .value,
                                                            })
                                                        }
                                                        placeholder="Optional"
                                                    />

                                                    <InputError
                                                        message={
                                                            form.errors[
                                                                `reference_ranges.${index}.critical_low`
                                                            ]
                                                        }
                                                    />
                                                </div>

                                                <div className="grid gap-2">
                                                    <Label
                                                        htmlFor={`range-${index}-critical-high`}
                                                    >
                                                        Critical high
                                                    </Label>

                                                    <Input
                                                        id={`range-${index}-critical-high`}
                                                        type="number"
                                                        inputMode="decimal"
                                                        step="any"
                                                        value={
                                                            range.critical_high
                                                        }
                                                        onChange={(event) =>
                                                            updateRange(index, {
                                                                critical_high:
                                                                    event.target
                                                                        .value,
                                                            })
                                                        }
                                                        placeholder="Optional"
                                                    />

                                                    <InputError
                                                        message={
                                                            form.errors[
                                                                `reference_ranges.${index}.critical_high`
                                                            ]
                                                        }
                                                    />
                                                </div>
                                            </>
                                        ) : (
                                            <div className="grid gap-2 md:col-span-2 lg:col-span-3">
                                                <Label
                                                    htmlFor={`range-${index}-text-range`}
                                                >
                                                    Text range
                                                </Label>

                                                <Input
                                                    id={`range-${index}-text-range`}
                                                    value={range.text_range}
                                                    onChange={(event) =>
                                                        updateRange(index, {
                                                            text_range:
                                                                event.target
                                                                    .value,
                                                        })
                                                    }
                                                    placeholder="e.g. Negative"
                                                    maxLength={255}
                                                    required
                                                />

                                                <InputError
                                                    message={
                                                        form.errors[
                                                            `reference_ranges.${index}.text_range`
                                                        ]
                                                    }
                                                />
                                            </div>
                                        )}
                                    </div>

                                    <InputError
                                        className="mt-2"
                                        message={
                                            form.errors[
                                                `reference_ranges.${index}`
                                            ]
                                        }
                                    />
                                </div>
                            ))}
                        </div>
                    )}
                </div>

                <div className="flex flex-wrap items-center gap-3 border-t pt-6">
                    <Button
                        type="submit"
                        disabled={form.processing}
                        data-test="save-test-component-button"
                    >
                        {form.processing
                            ? 'Saving...'
                            : isEditing
                              ? 'Save changes'
                              : 'Create component'}
                    </Button>

                    <Button type="button" variant="outline" asChild>
                        <Link href={index({ test: test.id })}>Cancel</Link>
                    </Button>
                </div>
            </form>
        </div>
    );
}
