import { Head } from '@inertiajs/react';
import LabTestForm from '@/components/lab-test-form';
import { index as categoriesIndex } from '@/routes/catalog/categories';
import { edit, index } from '@/routes/catalog/tests';
import type { CategoryOption, LabTest, SampleTypeOption } from '@/types';

type Props = {
    test: LabTest;
    categories: CategoryOption[];
    sample_types: SampleTypeOption[];
};

export default function EditLabTest({ test, categories, sample_types }: Props) {
    return (
        <>
            <Head title={`Edit ${test.code}`} />

            <div className="px-4 py-6">
                <LabTestForm
                    test={test}
                    categories={categories}
                    sample_types={sample_types}
                />
            </div>
        </>
    );
}

EditLabTest.layout = (props: Props) => ({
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
            title: props.test.code,
            href: edit(props.test.id),
        },
    ],
});
