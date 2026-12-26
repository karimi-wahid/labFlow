import { Head } from '@inertiajs/react';
import LabTestComponentForm from '@/components/lab-test-component-form';
import { index as categoriesIndex } from '@/routes/catalog/categories';
import { edit as testsEdit, index as testsIndex } from '@/routes/catalog/tests';
import {
    edit,
    index as componentsIndex,
} from '@/routes/catalog/tests/components';
import type {
    GenderOption,
    InputTypeOption,
    LabTest,
    LabTestComponent,
} from '@/types';

type Props = {
    test: LabTest;
    component: LabTestComponent;
    input_types: InputTypeOption[];
    genders: GenderOption[];
    has_results: boolean;
};

export default function EditLabTestComponent({
    test,
    component,
    input_types,
    genders,
    has_results,
}: Props) {
    return (
        <>
            <Head title={`Edit ${component.name}`} />

            <div className="px-4 py-6">
                <LabTestComponentForm
                    test={test}
                    component={component}
                    input_types={input_types}
                    genders={genders}
                    hasResults={has_results}
                />
            </div>
        </>
    );
}

EditLabTestComponent.layout = (props: Props) => ({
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
            title: props.component.name,
            href: edit({
                test: props.test.id,
                component: props.component.id,
            }),
        },
    ],
});
