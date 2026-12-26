import { Form } from '@inertiajs/react';
import LabTestComponentController from '@/actions/App/Http/Controllers/Catalog/LabTestComponentController';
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
import type { LabTest, LabTestComponentListItem } from '@/types';

type Props = {
    test: LabTest;
    component: LabTestComponentListItem;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

export default function DeleteLabTestComponentDialog({
    test,
    component,
    open,
    onOpenChange,
}: Props) {
    const hasResults = component.results_count > 0;
    const resultsLabel = component.results_count === 1 ? 'result' : 'results';

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Delete component</DialogTitle>

                    <DialogDescription>
                        {hasResults
                            ? `"${component.name}" has ${component.results_count} recorded ${resultsLabel}. Components with recorded results are kept for historical orders.`
                            : `Are you sure you want to delete "${component.name}"? Its reference ranges will also be removed. This action cannot be undone.`}
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...LabTestComponentController.destroy.form({
                        test: test.id,
                        component: component.id,
                    })}
                >
                    {({ processing, errors }) => (
                        <>
                            <InputError message={errors.component} />

                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button variant="secondary" type="button">
                                        {hasResults ? 'Close' : 'Cancel'}
                                    </Button>
                                </DialogClose>

                                <Button
                                    variant="destructive"
                                    disabled={processing || hasResults}
                                    data-test={`confirm-delete-component-${component.id}`}
                                >
                                    {processing
                                        ? 'Deleting...'
                                        : 'Delete component'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
