import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import LabTestController from '@/actions/App/Http/Controllers/Catalog/LabTestController';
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
import { create as createCategory, index } from '@/routes/catalog/categories';
import { index as testsIndex } from '@/routes/catalog/tests';
import type {
    CategoryOption,
    LabTest,
    SampleType,
    SampleTypeOption,
} from '@/types';

type Props = {
    test?: LabTest;
    categories: CategoryOption[];
    sample_types: SampleTypeOption[];
};

export default function LabTestForm({ test, categories, sample_types }: Props) {
    const form = useForm({
        code: test?.code ?? '',
        name: test?.name ?? '',
        test_category_id: String(test?.test_category_id ?? ''),
        sample_type: test?.sample_type ?? '',
        method: test?.method ?? '',
        price: test?.price ?? '',
        turnaround_hours:
            test?.turnaround_hours === null ||
            test?.turnaround_hours === undefined
                ? ''
                : String(test.turnaround_hours),
        is_active: test?.is_active ?? true,
        sort_order: String(test?.sort_order ?? 0),
    });

    const isEditing = test !== undefined;
    const hasCategories = categories.length > 0;

    function handleSubmit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        if (test) {
            form.put(LabTestController.update.url(test.id), {
                preserveScroll: true,
            });
        } else {
            form.post(LabTestController.store.url(), {
                preserveScroll: true,
            });
        }
    }

    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title={isEditing ? 'Edit test' : 'New test'}
                description={
                    test
                        ? `Update ${test.code} in the laboratory catalog.`
                        : 'Add a test, its sample type, and its price to the catalog.'
                }
            />

            {!hasCategories && (
                <div className="rounded-lg border border-dashed p-4 text-sm">
                    <p className="font-medium">Create a category first</p>
                    <p className="mt-1 text-muted-foreground">
                        Every catalog test belongs to a category.{' '}
                        <Link
                            href={createCategory()}
                            className="font-medium text-primary underline underline-offset-4"
                        >
                            Create a test category
                        </Link>
                        .
                    </p>
                </div>
            )}

            <form onSubmit={handleSubmit} className="space-y-6">
                <div className="grid gap-6 md:grid-cols-2">
                    <div className="grid gap-2">
                        <Label htmlFor="code">Code</Label>

                        <Input
                            id="code"
                            name="code"
                            value={form.data.code}
                            onChange={(event) =>
                                form.setData(
                                    'code',
                                    event.target.value.toUpperCase(),
                                )
                            }
                            className="mt-1 block w-full uppercase"
                            placeholder="e.g. CBC"
                            autoComplete="off"
                            maxLength={32}
                            pattern="[A-Za-z0-9][A-Za-z0-9_.\-]*"
                            required
                            autoFocus
                        />

                        <p className="text-sm text-muted-foreground">
                            Letters, numbers, dots, dashes and underscores.
                            Stored in uppercase and unique across this
                            laboratory's catalog.
                        </p>

                        <InputError
                            className="mt-2"
                            message={form.errors.code}
                        />
                    </div>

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
                            placeholder="e.g. Complete Blood Count"
                            autoComplete="off"
                            maxLength={255}
                            required
                        />

                        <InputError
                            className="mt-2"
                            message={form.errors.name}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="test_category_id">Category</Label>

                        <Select
                            value={form.data.test_category_id}
                            onValueChange={(value) =>
                                form.setData('test_category_id', value)
                            }
                            disabled={!hasCategories}
                        >
                            <SelectTrigger
                                id="test_category_id"
                                className="mt-1 w-full"
                            >
                                <SelectValue placeholder="Select a category" />
                            </SelectTrigger>
                            <SelectContent>
                                {categories.map((category) => (
                                    <SelectItem
                                        key={category.id}
                                        value={String(category.id)}
                                    >
                                        {category.name}
                                        {category.is_active
                                            ? ''
                                            : ' (inactive)'}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <InputError
                            className="mt-2"
                            message={form.errors.test_category_id}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="sample_type">Sample type</Label>

                        <Select
                            value={form.data.sample_type}
                            onValueChange={(value) =>
                                form.setData('sample_type', value as SampleType)
                            }
                        >
                            <SelectTrigger
                                id="sample_type"
                                className="mt-1 w-full"
                            >
                                <SelectValue placeholder="Select a sample type" />
                            </SelectTrigger>
                            <SelectContent>
                                {sample_types.map((sampleType) => (
                                    <SelectItem
                                        key={sampleType.value}
                                        value={sampleType.value}
                                    >
                                        {sampleType.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <InputError
                            className="mt-2"
                            message={form.errors.sample_type}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="price">Price (AFN)</Label>

                        <Input
                            id="price"
                            name="price"
                            type="number"
                            inputMode="decimal"
                            min={0}
                            max={10000000}
                            step="0.01"
                            value={form.data.price}
                            onChange={(event) =>
                                form.setData('price', event.target.value)
                            }
                            className="mt-1 block w-full max-w-56"
                            placeholder="0"
                            required
                        />

                        <p className="text-sm text-muted-foreground">
                            Non-negative amount in Afghan afghani. Price changes
                            are recorded in the audit trail.
                        </p>

                        <InputError
                            className="mt-2"
                            message={form.errors.price}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="method">Method</Label>

                        <Input
                            id="method"
                            name="method"
                            value={form.data.method}
                            onChange={(event) =>
                                form.setData('method', event.target.value)
                            }
                            className="mt-1 block w-full"
                            placeholder="e.g. Automated analyzer"
                            autoComplete="off"
                            maxLength={255}
                        />

                        <InputError
                            className="mt-2"
                            message={form.errors.method}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="turnaround_hours">
                            Turnaround hours
                        </Label>

                        <Input
                            id="turnaround_hours"
                            name="turnaround_hours"
                            type="number"
                            min={1}
                            max={65535}
                            value={form.data.turnaround_hours}
                            onChange={(event) =>
                                form.setData(
                                    'turnaround_hours',
                                    event.target.value,
                                )
                            }
                            className="mt-1 block w-full max-w-56"
                            placeholder="Optional"
                        />

                        <InputError
                            className="mt-2"
                            message={form.errors.turnaround_hours}
                        />
                    </div>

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
                            Lower numbers appear first in the catalog.
                        </p>

                        <InputError
                            className="mt-2"
                            message={form.errors.sort_order}
                        />
                    </div>
                </div>

                <div className="grid gap-2">
                    <div className="flex items-center gap-2">
                        <Checkbox
                            id="is_active"
                            checked={form.data.is_active}
                            onCheckedChange={(checked) =>
                                form.setData('is_active', checked === true)
                            }
                        />
                        <Label htmlFor="is_active">Active</Label>
                    </div>

                    <p className="text-sm text-muted-foreground">
                        Inactive tests are hidden from new orders but remain on
                        historical orders.
                    </p>

                    <InputError
                        className="mt-2"
                        message={form.errors.is_active}
                    />
                </div>

                <div className="flex flex-wrap items-center gap-3">
                    <Button
                        type="submit"
                        disabled={form.processing || !hasCategories}
                        data-test="save-test-button"
                    >
                        {form.processing
                            ? 'Saving...'
                            : isEditing
                              ? 'Save changes'
                              : 'Create test'}
                    </Button>

                    <Button type="button" variant="outline" asChild>
                        <Link href={isEditing ? testsIndex() : index()}>
                            Cancel
                        </Link>
                    </Button>
                </div>
            </form>
        </div>
    );
}
