import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import TestCategoryController from '@/actions/App/Http/Controllers/Catalog/TestCategoryController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/catalog/categories';
import type { TestCategory } from '@/types';

type Props = {
    category?: TestCategory;
};

export default function TestCategoryForm({ category }: Props) {
    const form = useForm({
        name: category?.name ?? '',
        sort_order: String(category?.sort_order ?? 0),
        is_active: category?.is_active ?? true,
    });

    const isEditing = category !== undefined;

    function handleSubmit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        if (category) {
            form.put(TestCategoryController.update.url(category.id), {
                preserveScroll: true,
            });
        } else {
            form.post(TestCategoryController.store.url(), {
                preserveScroll: true,
            });
        }
    }

    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title={isEditing ? 'Edit test category' : 'New test category'}
                description={
                    category
                        ? `Update how "${category.name}" appears in the catalog.`
                        : 'Group related tests so the catalog is easy to browse.'
                }
            />

            <form onSubmit={handleSubmit} className="space-y-6">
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
                        placeholder="e.g. Hematology"
                        autoComplete="off"
                        required
                        autoFocus
                    />

                    <InputError className="mt-2" message={form.errors.name} />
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
                        Lower numbers appear first. Categories with the same
                        number are sorted alphabetically.
                    </p>

                    <InputError
                        className="mt-2"
                        message={form.errors.sort_order}
                    />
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
                        Inactive categories stay hidden from new orders.
                    </p>

                    <InputError
                        className="mt-2"
                        message={form.errors.is_active}
                    />
                </div>

                <div className="flex items-center gap-3">
                    <Button
                        type="submit"
                        disabled={form.processing}
                        data-test="save-test-category-button"
                    >
                        {form.processing
                            ? 'Saving...'
                            : isEditing
                              ? 'Save changes'
                              : 'Create category'}
                    </Button>

                    <Button type="button" variant="outline" asChild>
                        <Link href={index()}>Cancel</Link>
                    </Button>
                </div>
            </form>
        </div>
    );
}
