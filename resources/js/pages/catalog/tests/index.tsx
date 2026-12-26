import { Form, Head, Link, router } from '@inertiajs/react';
import { Plus, Search, Sparkles, X } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import LabTestController from '@/actions/App/Http/Controllers/Catalog/LabTestController';
import TestActionsMenu from '@/components/test-actions-menu';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { usePermissions } from '@/hooks/use-permissions';
import { index as categoriesIndex } from '@/routes/catalog/categories';
import { create, index } from '@/routes/catalog/tests';
import type {
    CategoryOption,
    LabTest,
    LabTestFilters,
    Paginated,
} from '@/types';

type Props = {
    tests: Paginated<LabTest>;
    categories: CategoryOption[];
    filters: LabTestFilters;
    has_tests: boolean;
};

type StatusFilter = 'all' | 'active' | 'inactive';

function paginationLabel(label: string): string {
    return label.replace('&laquo;', '«').replace('&raquo;', '»');
}

export default function LabTestsIndex({
    tests,
    categories,
    filters,
    has_tests: hasTests,
}: Props) {
    const canLoadStarterCatalog = usePermissions().includes(
        'lab.settings.manage',
    );
    const [search, setSearch] = useState(filters.search);
    const [category, setCategory] = useState(
        filters.category === '' ? 'all' : filters.category,
    );
    const [status, setStatus] = useState<StatusFilter>(
        filters.status === '' ? 'all' : filters.status,
    );
    const [togglingId, setTogglingId] = useState<number | null>(null);

    const hasActiveFilters =
        filters.search !== '' ||
        filters.category !== '' ||
        filters.status !== '';

    function applyFilters(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        router.get(
            index.url(),
            {
                ...(search.trim() !== '' ? { search: search.trim() } : {}),
                ...(category !== 'all' ? { category } : {}),
                ...(status !== 'all' ? { status } : {}),
            },
            {
                preserveScroll: true,
                preserveState: true,
                replace: true,
            },
        );
    }

    function clearFilters(): void {
        setSearch('');
        setCategory('all');
        setStatus('all');

        router.get(
            index.url(),
            {},
            { preserveScroll: true, preserveState: true },
        );
    }

    function toggleActive(test: LabTest): void {
        const action = test.is_active
            ? LabTestController.deactivate
            : LabTestController.activate;

        setTogglingId(test.id);

        router.patch(
            action.url(test.id),
            {},
            {
                preserveScroll: true,
                onFinish: () => setTogglingId(null),
            },
        );
    }

    return (
        <>
            <Head title="Test catalog" />

            <div className="space-y-6 px-4 py-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <header className="space-y-0.5">
                        <h1 className="text-xl font-semibold tracking-tight">
                            Test catalog
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Maintain the tests and prices available on new
                            laboratory orders.
                        </p>
                    </header>

                    <div className="flex flex-wrap items-center gap-2">
                        <Button variant="outline" asChild>
                            <Link href={categoriesIndex()}>Categories</Link>
                        </Button>

                        <Button asChild>
                            <Link href={create()} data-test="new-test-button">
                                <Plus />
                                New test
                            </Link>
                        </Button>
                    </div>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Find tests</CardTitle>
                        <CardDescription>
                            Search by code or name and narrow the list by
                            category or status.
                        </CardDescription>
                    </CardHeader>

                    <CardContent>
                        <form
                            onSubmit={applyFilters}
                            className="grid gap-4 md:grid-cols-2 lg:grid-cols-4 lg:items-end"
                        >
                            <div className="grid gap-2">
                                <Label htmlFor="search">Search</Label>

                                <div className="relative">
                                    <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />

                                    <Input
                                        id="search"
                                        name="search"
                                        value={search}
                                        onChange={(event) =>
                                            setSearch(event.target.value)
                                        }
                                        className="pl-8"
                                        placeholder="Code or name"
                                        autoComplete="off"
                                    />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="category">Category</Label>

                                <Select
                                    value={category}
                                    onValueChange={setCategory}
                                >
                                    <SelectTrigger
                                        id="category"
                                        className="w-full"
                                    >
                                        <SelectValue placeholder="All categories" />
                                    </SelectTrigger>

                                    <SelectContent>
                                        <SelectItem value="all">
                                            All categories
                                        </SelectItem>

                                        {categories.map((option) => (
                                            <SelectItem
                                                key={option.id}
                                                value={String(option.id)}
                                            >
                                                {option.name}
                                                {option.is_active
                                                    ? ''
                                                    : ' (inactive)'}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="status">Status</Label>

                                <Select
                                    value={status}
                                    onValueChange={(value) =>
                                        setStatus(value as StatusFilter)
                                    }
                                >
                                    <SelectTrigger
                                        id="status"
                                        className="w-full"
                                    >
                                        <SelectValue placeholder="All statuses" />
                                    </SelectTrigger>

                                    <SelectContent>
                                        <SelectItem value="all">
                                            All statuses
                                        </SelectItem>
                                        <SelectItem value="active">
                                            Active
                                        </SelectItem>
                                        <SelectItem value="inactive">
                                            Inactive
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="flex flex-wrap items-center gap-2">
                                <Button type="submit" data-test="apply-filters">
                                    Apply filters
                                </Button>

                                {hasActiveFilters && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={clearFilters}
                                        data-test="clear-filters"
                                    >
                                        <X />
                                        Clear
                                    </Button>
                                )}
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Tests</CardTitle>
                        <CardDescription>
                            {tests.total === 0
                                ? hasTests
                                    ? 'No tests match this view.'
                                    : 'The catalog is empty.'
                                : `${tests.total} ${
                                      tests.total === 1 ? 'test' : 'tests'
                                  } sorted for catalog browsing.`}
                        </CardDescription>
                    </CardHeader>

                    <CardContent>
                        {tests.data.length === 0 ? (
                            <div className="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">
                                {!hasTests ? (
                                    <>
                                        <p className="font-medium text-foreground">
                                            No catalog tests yet
                                        </p>
                                        <p className="mt-1">
                                            {canLoadStarterCatalog
                                                ? 'Load a starter catalog of common tests with components and reference ranges, or add your first test manually.'
                                                : 'Add your first test so it can be ordered and priced.'}
                                        </p>
                                        <div className="mt-4 flex flex-wrap items-center justify-center gap-2">
                                            {canLoadStarterCatalog && (
                                                <Form
                                                    {...LabTestController.applyStarterCatalog.form()}
                                                >
                                                    {({ processing }) => (
                                                        <Button
                                                            type="submit"
                                                            disabled={
                                                                processing
                                                            }
                                                            data-test="starter-catalog-button"
                                                        >
                                                            <Sparkles />
                                                            {processing
                                                                ? 'Loading starter catalog...'
                                                                : 'Load starter catalog'}
                                                        </Button>
                                                    )}
                                                </Form>
                                            )}

                                            <Button variant="outline" asChild>
                                                <Link href={create()}>
                                                    Add test manually
                                                </Link>
                                            </Button>
                                        </div>
                                    </>
                                ) : hasActiveFilters ? (
                                    <>
                                        <p className="font-medium text-foreground">
                                            No tests match these filters
                                        </p>
                                        <p className="mt-1">
                                            Try another search or clear the
                                            filters to see every test.
                                        </p>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            className="mt-4"
                                            onClick={clearFilters}
                                        >
                                            Clear filters
                                        </Button>
                                    </>
                                ) : (
                                    <>
                                        <p className="font-medium text-foreground">
                                            No tests match this view
                                        </p>
                                        <p className="mt-1">
                                            Try another page or adjust your
                                            filters.
                                        </p>
                                    </>
                                )}
                            </div>
                        ) : (
                            <div className="space-y-4">
                                <div className="overflow-x-auto">
                                    <table className="w-full text-sm">
                                        <thead>
                                            <tr className="border-b text-left text-muted-foreground">
                                                <th className="py-2 pr-4 font-medium">
                                                    Code
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    Name
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    Category
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    Sample
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    Method
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    Price
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    Turnaround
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
                                            {tests.data.map((test) => (
                                                <tr key={test.id}>
                                                    <td className="py-3 pr-4 font-mono font-medium">
                                                        {test.code}
                                                    </td>
                                                    <td className="py-3 pr-4 font-medium">
                                                        {test.name}
                                                    </td>
                                                    <td className="py-3 pr-4">
                                                        {test.category_name ??
                                                            'Uncategorized'}
                                                    </td>
                                                    <td className="py-3 pr-4">
                                                        {test.sample_type_label}
                                                    </td>
                                                    <td className="py-3 pr-4">
                                                        {test.method ?? '—'}
                                                    </td>
                                                    <td className="py-3 pr-4 tabular-nums">
                                                        {test.price_formatted}
                                                    </td>
                                                    <td className="py-3 pr-4 tabular-nums">
                                                        {test.turnaround_hours ===
                                                        null
                                                            ? '—'
                                                            : `${test.turnaround_hours} h`}
                                                    </td>
                                                    <td className="py-3 pr-4">
                                                        <Badge
                                                            variant={
                                                                test.is_active
                                                                    ? 'default'
                                                                    : 'secondary'
                                                            }
                                                        >
                                                            {test.is_active
                                                                ? 'Active'
                                                                : 'Inactive'}
                                                        </Badge>
                                                    </td>
                                                    <td className="py-3">
                                                        <div className="flex justify-end">
                                                            <TestActionsMenu
                                                                test={test}
                                                                toggling={
                                                                    togglingId ===
                                                                    test.id
                                                                }
                                                                onToggle={
                                                                    toggleActive
                                                                }
                                                            />
                                                        </div>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>

                                <div className="flex flex-wrap items-center justify-between gap-3 border-t pt-4 text-sm">
                                    <p className="text-muted-foreground">
                                        Showing {tests.from ?? 0}–
                                        {tests.to ?? 0} of {tests.total}{' '}
                                        {tests.total === 1 ? 'test' : 'tests'}
                                    </p>

                                    {tests.last_page > 1 && (
                                        <nav
                                            className="flex flex-wrap items-center gap-1"
                                            aria-label="Pagination"
                                        >
                                            {tests.links.map((link, index) =>
                                                link.url === null ? (
                                                    <Button
                                                        key={`${link.label}-${index}`}
                                                        variant="outline"
                                                        size="sm"
                                                        disabled
                                                    >
                                                        {paginationLabel(
                                                            link.label,
                                                        )}
                                                    </Button>
                                                ) : (
                                                    <Button
                                                        key={`${link.label}-${index}`}
                                                        variant={
                                                            link.active
                                                                ? 'default'
                                                                : 'outline'
                                                        }
                                                        size="sm"
                                                        asChild
                                                    >
                                                        <Link
                                                            href={link.url}
                                                            preserveScroll
                                                        >
                                                            {paginationLabel(
                                                                link.label,
                                                            )}
                                                        </Link>
                                                    </Button>
                                                ),
                                            )}
                                        </nav>
                                    )}
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

LabTestsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Catalog',
            href: categoriesIndex(),
        },
        {
            title: 'Tests',
            href: index(),
        },
    ],
};
