import { Link } from '@inertiajs/react';
import { MoreHorizontal, Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';
import DeleteLabTestComponentDialog from '@/components/delete-lab-test-component-dialog';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { edit } from '@/routes/catalog/tests/components';
import type { LabTest, LabTestComponentListItem } from '@/types';

type Props = {
    test: LabTest;
    component: LabTestComponentListItem;
};

export default function LabTestComponentActionsMenu({
    test,
    component,
}: Props) {
    const [deleteOpen, setDeleteOpen] = useState(false);

    return (
        <>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button
                        variant="ghost"
                        size="icon"
                        className="size-8"
                        aria-label={`Actions for ${component.name}`}
                        data-test={`component-actions-${component.id}`}
                    >
                        <MoreHorizontal />
                    </Button>
                </DropdownMenuTrigger>

                <DropdownMenuContent align="end" className="w-40">
                    <DropdownMenuItem asChild>
                        <Link
                            href={edit({
                                test: test.id,
                                component: component.id,
                            })}
                            className="cursor-pointer"
                            data-test={`edit-component-${component.id}`}
                        >
                            <Pencil />
                            Edit
                        </Link>
                    </DropdownMenuItem>

                    <DropdownMenuItem
                        variant="destructive"
                        onSelect={() => setDeleteOpen(true)}
                        data-test={`delete-component-${component.id}`}
                    >
                        <Trash2 />
                        Delete
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>

            <DeleteLabTestComponentDialog
                test={test}
                component={component}
                open={deleteOpen}
                onOpenChange={setDeleteOpen}
            />
        </>
    );
}
