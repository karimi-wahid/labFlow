import { Form } from '@inertiajs/react';
import TestCategoryController from '@/actions/App/Http/Controllers/Catalog/TestCategoryController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { TestCategory } from '@/types';

type Props = {
    category: TestCategory;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

export default function DeleteCategoryDialog({
    category,
    open,
    onOpenChange,
}: Props) {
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
