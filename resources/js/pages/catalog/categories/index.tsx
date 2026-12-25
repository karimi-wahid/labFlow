import { Form, Head, Link } from '@inertiajs/react';
import { MoreHorizontal, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import TestCategoryController from '@/actions/App/Http/Controllers/Catalog/TestCategoryController';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { create, edit, index } from '@/routes/catalog/categories';
import { index as testsIndex } from '@/routes/catalog/tests';
import type { TestCategory } from '@/types';

type Props = {
    categories: TestCategory[];
};

type DeleteCategoryDialogProps = {
    category: TestCategory;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

function DeleteCategoryDialog({
    category,
    open,
    onOpenChange,
}: DeleteCategoryDialogProps) {
    const hasTests = category.tests_count > 0;
    const testsLabel = category.tests_count === 1 ? 'test' : 'tests';

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Delete category</DialogTitle>

                    <DialogDescription>
                        {hasTests
                            ? `"${category.name}" still contains ${category.tests_count} ${testsLabel}. Move or delete those tests before deleting the category.`
                            : `Are you sure you want to delete "${category.name}"? This action cannot be undone.`}
                    </DialogDescription>
                </DialogHeader>

                <Form {...TestCategoryController.destroy.form(category.id)}>
                    {({ processing, errors }) => (
                        <>
                            <InputError message={errors.category} />

                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button variant="secondary" type="button">
                                        {hasTests ? 'Close' : 'Cancel'}
                                    </Button>
                                </DialogClose>

                                <Button
                                    variant="destructive"
                                    disabled={processing || hasTests}
                                    data-test={`confirm-delete-category-${category.id}`}
                                >
                                    {processing
                                        ? 'Deleting...'
                                        : 'Delete category'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function CategoryActionsMenu({ category }: { category: TestCategory }) {
    const [deleteOpen, setDeleteOpen] = useState(false);

    return (
        <>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button
                        variant="ghost"
                        size="icon"
                        className="size-8"
                        aria-label={`Actions for ${category.name}`}
                        data-test={`category-actions-${category.id}`}
                    >
                        <MoreHorizontal />
                    </Button>
                </DropdownMenuTrigger>

                <DropdownMenuContent align="end" className="w-40">
                    <DropdownMenuItem asChild>
                        <Link
                            href={edit(category.id)}
                            className="cursor-pointer"
                            data-test={`edit-category-${category.id}`}
                        >
                            <Pencil />
                            Edit
                        </Link>
                    </DropdownMenuItem>

                    <DropdownMenuItem
                        variant="destructive"
                        onSelect={() => setDeleteOpen(true)}
                        data-test={`delete-category-${category.id}`}
                    >
                        <Trash2 />
                        Delete
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>

            <DeleteCategoryDialog
                category={category}
                open={deleteOpen}
                onOpenChange={setDeleteOpen}
            />
        </>
    );
}

export default function TestCategoriesIndex({ categories }: Props) {
    return (
        <>
            <Head title="Test categories" />

            <div className="space-y-6 px-4 py-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <header className="space-y-0.5">
                        <h1 className="text-xl font-semibold tracking-tight">
                            Test categories
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Organize the laboratory test catalog into ordered
                            groups.
                        </p>
                    </header>

                    <div className="flex flex-wrap items-center gap-2">
                        <Button variant="outline" asChild>
                            <Link href={testsIndex()}>Manage tests</Link>
                        </Button>

                        <Button asChild>
                            <Link
                                href={create()}
                                data-test="new-category-button"
                            >
                                <Plus />
                                New category
                            </Link>
                        </Button>
                    </div>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Categories</CardTitle>
                        <CardDescription>
                            {categories.length === 0
                                ? 'No test categories have been created yet.'
                                : `${categories.length} ${
                                      categories.length === 1
                                          ? 'category'
                                          : 'categories'
                                  } sorted for catalog browsing.`}
                        </CardDescription>
                    </CardHeader>

                    <CardContent>
                        {categories.length === 0 ? (
                            <div className="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">
                                <p className="font-medium text-foreground">
                                    No test categories yet
                                </p>
                                <p className="mt-1">
                                    Create your first category to start
                                    organizing the catalog.
                                </p>
                            </div>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-sm">
                                    <thead>
                                        <tr className="border-b text-left text-muted-foreground">
                                            <th className="py-2 pr-4 font-medium">
                                                Name
                                            </th>
                                            <th className="py-2 pr-4 font-medium">
                                                Sort order
                                            </th>
                                            <th className="py-2 pr-4 font-medium">
                                                Tests
                                            </th>
                                            <th className="py-2 pr-4 font-medium">
                                                Status
                                            </th>
                                            <th className="py-2 text-right font-medium">
                                                Actions
                                            </th>
                                        </tr>
                                    </thead>

                                    <tbody className="divide-y">
                                        {categories.map((category) => (
                                            <tr key={category.id}>
                                                <td className="py-3 pr-4 font-medium">
                                                    {category.name}
                                                </td>
                                                <td className="py-3 pr-4 tabular-nums">
                                                    {category.sort_order}
                                                </td>
                                                <td className="py-3 pr-4 tabular-nums">
                                                    {category.tests_count}
                                                </td>
                                                <td className="py-3 pr-4">
                                                    <Badge
                                                        variant={
                                                            category.is_active
                                                                ? 'default'
                                                                : 'secondary'
                                                        }
                                                    >
                                                        {category.is_active
                                                            ? 'Active'
                                                            : 'Inactive'}
                                                    </Badge>
                                                </td>
                                                <td className="py-3">
                                                    <div className="flex justify-end">
                                                        <CategoryActionsMenu
                                                            category={category}
                                                        />
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

TestCategoriesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Catalog',
            href: index(),
        },
    ],
};
