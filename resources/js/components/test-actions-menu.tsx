import { Link } from '@inertiajs/react';
import {
    FlaskConical,
    MoreHorizontal,
    Pencil,
    Power,
    RotateCcw,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { edit } from '@/routes/catalog/tests';
import { index as componentsIndex } from '@/routes/catalog/tests/components';
import type { LabTest } from '@/types';

type Props = {
    test: LabTest;
    toggling: boolean;
    onToggle: (test: LabTest) => void;
};

export default function TestActionsMenu({ test, toggling, onToggle }: Props) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    className="size-8"
                    aria-label={`Actions for ${test.name}`}
                    data-test={`test-actions-${test.id}`}
                >
                    <MoreHorizontal />
                </Button>
            </DropdownMenuTrigger>

            <DropdownMenuContent align="end" className="w-40">
                <DropdownMenuItem asChild>
                    <Link
                        href={edit(test.id)}
                        className="cursor-pointer"
                        data-test={`edit-test-${test.id}`}
                    >
                        <Pencil />
                        Edit
                    </Link>
                </DropdownMenuItem>

                <DropdownMenuItem asChild>
                    <Link
                        href={componentsIndex({ test: test.id })}
                        className="cursor-pointer"
                        data-test={`test-components-${test.id}`}
                    >
                        <FlaskConical />
                        Components
                    </Link>
                </DropdownMenuItem>

                <DropdownMenuItem
                    disabled={toggling}
                    onSelect={() => onToggle(test)}
                    data-test={
                        test.is_active
                            ? `deactivate-test-${test.id}`
                            : `activate-test-${test.id}`
                    }
                >
                    {test.is_active ? (
                        <>
                            <Power />
                            Deactivate
                        </>
                    ) : (
                        <>
                            <RotateCcw />
                            Activate
                        </>
                    )}
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
