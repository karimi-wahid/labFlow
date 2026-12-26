import { Head } from '@inertiajs/react';
import LabTestComponentForm from '@/components/lab-test-component-form';
import { index as categoriesIndex } from '@/routes/catalog/categories';
import { edit as testsEdit, index as testsIndex } from '@/routes/catalog/tests';
import {
    create,
    index as componentsIndex,
} from '@/routes/catalog/tests/components';
import type { GenderOption, InputTypeOption, LabTest } from '@/types';

type Props = {
    test: LabTest;
    input_types: InputTypeOption[];
    genders: GenderOption[];
};

export default function CreateLabTestComponent({
    test,
    input_types,
    genders,
}: Props) {
    return (
        <>
            <Head title={`New component for ${test.code}`} />

            <div className="px-4 py-6">
                <LabTestComponentForm
                    test={test}
                    input_types={input_types}
                    genders={genders}
                />
            </div>
        </>
    );
}

CreateLabTestComponent.layout = (props: Props) => ({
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
        {
            title: 'New component',
            href: create({ test: props.test.id }),
        },
    ],
});
