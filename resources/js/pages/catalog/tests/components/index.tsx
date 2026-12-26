import { Head, Link, usePage } from '@inertiajs/react';
import { FlaskConical, Plus } from 'lucide-react';
import LabTestComponentActionsMenu from '@/components/lab-test-component-actions-menu';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { index as categoriesIndex } from '@/routes/catalog/categories';
import { edit as testsEdit, index as testsIndex } from '@/routes/catalog/tests';
import {
    create,
    index as componentsIndex,
} from '@/routes/catalog/tests/components';
import type {
    LabTest,
    LabTestComponentListItem,
    ReferenceRange,
} from '@/types';

type Props = {
    test: LabTest;
    components: LabTestComponentListItem[];
};

function formatAgeRange(
    minMonths: number | null,
    maxMonths: number | null,
): string {
    if (minMonths === null && maxMonths === null) {
        return '';
    }

    if (minMonths !== null && maxMonths !== null) {
        return `${minMonths}–${maxMonths} months`;
    }

    if (minMonths !== null) {
        return `from ${minMonths} months`;
    }

    return `up to ${maxMonths} months`;
}

function formatRangeSummary(
    range: ReferenceRange,
    component: LabTestComponentListItem,
): string {
    const gender = range.gender === 'any' ? 'Any' : range.gender;

    const age = formatAgeRange(range.age_min_months, range.age_max_months);

    const value =
        component.input_type === 'numeric'
            ? `${range.low ?? '—'}–${range.high ?? '—'}${
                  component.unit ? ` ${component.unit}` : ''
              }`
            : (range.text_range ?? '—');

    return `${gender}${age ? `, ${age}` : ''}: ${value}`;
}

export default function TestComponentsIndex({ test, components }: Props) {
    const { errors } = usePage().props;

    return (
        <>
            <Head title={`${test.code} components`} />

            <div className="space-y-6 px-4 py-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <header className="space-y-0.5">
                        <h1 className="text-xl font-semibold tracking-tight">
                            Test components
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Maintain the analytes, units, and reference ranges
                            for {test.code} / {test.name}.
                        </p>
                    </header>

                    <div className="flex flex-wrap items-center gap-2">
                        <Button variant="outline" asChild>
                            <Link href={testsIndex()}>Manage tests</Link>
                        </Button>

                        <Button variant="outline" asChild>
                            <Link href={testsEdit(test.id)}>Edit test</Link>
                        </Button>

                        <Button asChild>
                            <Link
                                href={create({ test: test.id })}
                                data-test="new-component-button"
                            >
                                <Plus />
                                New component
                            </Link>
                        </Button>
                    </div>
                </div>

                {errors.component && (
                    <div
                        role="alert"
                        className="rounded-lg border border-destructive/50 bg-destructive/10 p-4 text-sm text-destructive"
                    >
                        {errors.component}
                    </div>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>Components</CardTitle>
                        <CardDescription>
                            {components.length === 0
                                ? 'No components have been defined for this test yet.'
                                : `${components.length} ${
                                      components.length === 1
                                          ? 'component'
                                          : 'components'
                                  } sorted by sort order and name.`}
                        </CardDescription>
                    </CardHeader>

                    <CardContent>
                        {components.length === 0 ? (
                            <div className="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">
                                <p className="font-medium text-foreground">
                                    No components yet
                                </p>
                                <p className="mt-1">
                                    Add components such as Hemoglobin or
                                    Leukocytes with their unit and reference
                                    ranges.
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
                                                Type
                                            </th>
                                            <th className="py-2 pr-4 font-medium">
                                                Unit
                                            </th>
                                            <th className="py-2 pr-4 font-medium">
                                                Details
                                            </th>
                                            <th className="py-2 pr-4 font-medium">
                                                Reference ranges
                                            </th>
                                            <th className="py-2 pr-4 font-medium">
                                                Results
                                            </th>
                                            <th className="py-2 text-right font-medium">
                                                Actions
                                            </th>
                                        </tr>
                                    </thead>

                                    <tbody className="divide-y">
                                        {components.map((component) => (
                                            <tr key={component.id}>
                                                <td className="py-3 pr-4">
                                                    <div className="flex items-center gap-2 font-medium">
                                                        <FlaskConical className="size-4 text-muted-foreground" />
                                                        {component.name}
                                                    </div>
                                                    <Badge
                                                        variant={
                                                            component.is_required
                                                                ? 'default'
                                                                : 'secondary'
                                                        }
                                                        className="mt-1"
                                                    >
                                                        {component.is_required
                                                            ? 'Required'
                                                            : 'Optional'}
                                                    </Badge>
                                                </td>
                                                <td className="py-3 pr-4">
                                                    {component.input_type_label}
                                                </td>
                                                <td className="py-3 pr-4">
                                                    {component.unit ?? '—'}
                                                </td>
                                                <td className="py-3 pr-4">
                                                    {component.input_type ===
                                                    'numeric' ? (
                                                        <span className="text-muted-foreground">
                                                            Numeric bounds
                                                        </span>
                                                    ) : (
                                                        <div className="space-y-1">
                                                            <p>
                                                                Normal:{' '}
                                                                {component.normal_value ??
                                                                    '—'}
                                                            </p>
                                                            {component.options &&
                                                                component
                                                                    .options
                                                                    .length >
                                                                    0 && (
                                                                    <p className="text-xs text-muted-foreground">
                                                                        Options:{' '}
                                                                        {component.options.join(
                                                                            ', ',
                                                                        )}
                                                                    </p>
                                                                )}
                                                        </div>
                                                    )}
                                                </td>
                                                <td className="py-3 pr-4">
                                                    {component.reference_ranges
                                                        .length === 0 ? (
                                                        <span className="text-muted-foreground">
                                                            None
                                                        </span>
                                                    ) : (
                                                        <ul className="space-y-1 text-xs">
                                                            {component.reference_ranges.map(
                                                                (range) => (
                                                                    <li
                                                                        key={
                                                                            range.id
                                                                        }
                                                                    >
                                                                        {formatRangeSummary(
                                                                            range,
                                                                            component,
                                                                        )}
                                                                    </li>
                                                                ),
                                                            )}
                                                        </ul>
                                                    )}
                                                </td>
                                                <td className="py-3 pr-4 tabular-nums">
                                                    {component.results_count}
                                                </td>
                                                <td className="py-3">
                                                    <div className="flex justify-end">
                                                        <LabTestComponentActionsMenu
                                                            test={test}
                                                            component={
                                                                component
                                                            }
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

TestComponentsIndex.layout = (props: Props) => ({
    breadcrumbs: [
        {
            title: 'Catalog',
            href: categoriesIndex(),
        },
        {
            title: 'Tests',
            href: testsIndex(),
        },
        {
            title: props.test.code,
            href: testsEdit(props.test.id),
        },
        {
            title: 'Components',
            href: componentsIndex({ test: props.test.id }),
        },
    ],
});
