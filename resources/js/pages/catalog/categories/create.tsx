import { Head } from '@inertiajs/react';
import TestCategoryForm from '@/components/test-category-form';
import { create, index } from '@/routes/catalog/categories';

export default function CreateTestCategory() {
    return (
        <>
            <Head title="New test category" />

            <div className="px-4 py-6">
                <TestCategoryForm />
            </div>
        </>
    );
}

CreateTestCategory.layout = {
    breadcrumbs: [
        {
            title: 'Catalog',
            href: index(),
        },
        {
            title: 'New category',
            href: create(),
        },
    ],
};
