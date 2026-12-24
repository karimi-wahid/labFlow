import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

/**
 * The icon keys the backend navigation config may send to the shell.
 */
export type NavIconName =
    | 'dashboard'
    | 'patients'
    | 'orders'
    | 'samples'
    | 'worklist'
    | 'reviews'
    | 'catalog'
    | 'team';

/**
 * A main navigation item shared by the server after permission and plan filtering.
 */
export type NavigationItem = {
    key: string;
    title: string;
    href: string;
    icon: NavIconName | null;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | null;
    isActive?: boolean;
};
