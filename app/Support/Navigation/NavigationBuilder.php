<?php

namespace App\Support\Navigation;

use App\Models\Plan;
use App\Models\User;

class NavigationBuilder
{
    /**
     * Build the main navigation visible to the given user and plan.
     *
     * @return array<int, array{key: string, title: string, href: string, icon: string|null}>
     */
    public function main(?User $user, ?Plan $plan): array
    {
        if ($user === null) {
            return [];
        }

        /** @var array<int, array{key: string, title: string, route: string, icon: string|null, permission: string|null, requires_multi_user?: bool}> $configured */
        $configured = config('navigation.main', []);

        $items = [];

        foreach ($configured as $item) {
            if (! $this->isVisible($item, $user, $plan)) {
                continue;
            }

            $items[] = [
                'key' => $item['key'],
                'title' => $item['title'],
                'href' => route($item['route'], absolute: false),
                'icon' => $item['icon'],
            ];
        }

        return $items;
    }

    /**
     * @param  array{key: string, title: string, route: string, icon: string|null, permission: string|null, requires_multi_user?: bool}  $item
     */
    private function isVisible(array $item, User $user, ?Plan $plan): bool
    {
        $permission = $item['permission'] ?? null;

        if ($permission !== null && ! $user->hasPermission($permission)) {
            return false;
        }

        if (($item['requires_multi_user'] ?? false) && ($plan === null || $plan->isSolo())) {
            return false;
        }

        return true;
    }
}
