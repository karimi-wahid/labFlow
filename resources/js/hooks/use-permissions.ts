import { usePage } from '@inertiajs/react';
import type { Permission } from '@/types';

/**
 * The permissions shared with the frontend for the authenticated user.
 */
export function usePermissions(): Permission[] {
    return usePage().props.auth.user?.permissions ?? [];
}
