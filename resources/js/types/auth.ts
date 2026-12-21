export type UserRole =
    | 'Owner'
    | 'Doctor'
    | 'Receptionist'
    | 'LabTechnician'
    | 'Manager';

export type Permission =
    | 'patients.view'
    | 'patients.create'
    | 'patients.update'
    | 'orders.view'
    | 'orders.create'
    | 'orders.update'
    | 'orders.cancel'
    | 'samples.collect'
    | 'samples.receive'
    | 'samples.reject'
    | 'results.enter'
    | 'results.approve'
    | 'results.reject'
    | 'results.amend'
    | 'reports.view'
    | 'reports.print'
    | 'invoices.view'
    | 'invoices.discount'
    | 'invoices.void'
    | 'payments.record'
    | 'finance.view'
    | 'operations.view'
    | 'catalog.manage'
    | 'users.manage'
    | 'lab.settings.manage'
    | 'plan.view'
    | 'audit.view';

export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    role: UserRole | null;
    role_label: string | null;
    is_owner: boolean;
    is_platform_admin: boolean;
    permissions: Permission[];
    created_at: string | null;
    updated_at: string | null;
    [key: string]: unknown;
};

export type Auth = {
    user: User | null;
};
