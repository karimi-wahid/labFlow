import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import CategoryActionsMenu from '@/components/category-actions-menu';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { create, index } from '@/routes/catalog/categories';
import { index as testsIndex } from '@/routes/catalog/tests';
import type { TestCategory } from '@/types';

type Props = {
    categories: TestCategory[];
};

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
