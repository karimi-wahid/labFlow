import type { NavItem, Permission } from '@/types';

/**
 * Keep only the navigation items the current user is allowed to see.
 *
 * Items without a permission are always visible.
 */
export function filterNavItems(
    items: NavItem[],
    permissions: Permission[],
): NavItem[] {
    return items.filter(
        (item) =>
            item.permission === undefined ||
            permissions.includes(item.permission),
    );
}
