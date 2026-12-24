<?php

use App\Enums\Permission;

return [
    /**
     * The single source of truth for the application's main navigation.
     *
     * Each item is filtered by permission and by the tenant's plan before it is
     * shared with the frontend. Permissionless items are visible to every
     * authenticated user; multi-user items are hidden on the Solo plan.
     */
    'main' => [
        [
            'key' => 'dashboard',
            'title' => 'Dashboard',
            'route' => 'dashboard',
            'icon' => 'dashboard',
            'permission' => null,
            'requires_multi_user' => false,
        ],
        [
            'key' => 'patients',
            'title' => 'Patients',
            'route' => 'patients.index',
            'icon' => 'patients',
            'permission' => Permission::PatientsView->value,
            'requires_multi_user' => false,
        ],
        [
            'key' => 'orders',
            'title' => 'Orders',
            'route' => 'orders.index',
            'icon' => 'orders',
            'permission' => Permission::OrdersView->value,
            'requires_multi_user' => false,
        ],
        [
            'key' => 'samples',
            'title' => 'Samples',
            'route' => 'samples.index',
            'icon' => 'samples',
            'permission' => Permission::SamplesCollect->value,
            'requires_multi_user' => false,
        ],
        [
            'key' => 'lab-worklist',
            'title' => 'Lab Worklist',
            'route' => 'lab.worklist',
            'icon' => 'worklist',
            'permission' => Permission::ResultsEnter->value,
            'requires_multi_user' => false,
        ],
        [
            'key' => 'reviews',
            'title' => 'Reviews',
            'route' => 'reviews.index',
            'icon' => 'reviews',
            'permission' => Permission::ResultsApprove->value,
            'requires_multi_user' => false,
        ],
        [
            'key' => 'catalog',
            'title' => 'Catalog',
            'route' => 'catalog.categories.index',
            'icon' => 'catalog',
            'permission' => Permission::CatalogManage->value,
            'requires_multi_user' => false,
        ],
        [
            'key' => 'team',
            'title' => 'Team',
            'route' => 'team.index',
            'icon' => 'team',
            'permission' => Permission::UsersManage->value,
            'requires_multi_user' => true,
        ],
    ],
];
