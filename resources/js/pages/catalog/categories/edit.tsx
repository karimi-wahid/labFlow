import { Head } from '@inertiajs/react';
import TestCategoryForm from '@/components/test-category-form';
import { edit, index } from '@/routes/catalog/categories';
import type { TestCategory } from '@/types';

type Props = {
    category: TestCategory;
};

export default function EditTestCategory({ category }: Props) {
    return (
        <>
            <Head title="Edit test category" />

            <div className="px-4 py-6">
                <TestCategoryForm category={category} />
            </div>
        </>
    );
}

EditTestCategory.layout = (props: Props) => ({
    breadcrumbs: [
        {
            title: 'Catalog',
            href: index(),
        },
        {
            title: props.category.name,
            href: edit(props.category.id),
        },
    ],
});
