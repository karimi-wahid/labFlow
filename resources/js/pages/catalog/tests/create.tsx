import { Head } from '@inertiajs/react';
import LabTestForm from '@/components/lab-test-form';
import { index as categoriesIndex } from '@/routes/catalog/categories';
import { create, index } from '@/routes/catalog/tests';
import type { CategoryOption, SampleTypeOption } from '@/types';

type Props = {
    categories: CategoryOption[];
    sample_types: SampleTypeOption[];
};

export default function CreateLabTest({ categories, sample_types }: Props) {
    return (
        <>
            <Head title="New test" />

            <div className="px-4 py-6">
                <LabTestForm
                    categories={categories}
                    sample_types={sample_types}
                />
            </div>
        </>
    );
}

CreateLabTest.layout = {
    breadcrumbs: [
        {
            title: 'Catalog',
            href: categoriesIndex(),
        },
        {
            title: 'Tests',
            href: index(),
        },
        {
            title: 'New test',
            href: create(),
        },
    ],
};
