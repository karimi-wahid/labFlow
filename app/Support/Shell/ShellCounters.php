<?php

namespace App\Support\Shell;

use App\Enums\Permission;
use App\Models\Order;
use App\Models\Patient;
use App\Models\Tenant;
use App\Models\User;
use Inertia\DeferProp;
use Inertia\Inertia;

class ShellCounters
{
    /**
     * Seconds the browser may reuse loaded counters on pages that do not show them.
     */
    public const int CLIENT_TTL_SECONDS = 300;

    /**
     * The deferred counters prop, or null when the user has no laboratory.
     *
     * The prop is resolved once and reused across visits so that ordinary page
     * loads do not trigger an extra request. Pass fresh to reload it, as the
     * dashboard does, so the page that displays the counters is always current.
     */
    public function prop(?User $user, ?Tenant $tenant, bool $fresh = false): ?DeferProp
    {
        if ($user === null || $tenant === null) {
            return null;
        }

        return Inertia::defer(fn (): array => $this->resolve($user, $tenant))
            ->once(until: self::CLIENT_TTL_SECONDS)
            ->fresh($fresh);
    }

    /**
     * Count the records the user is allowed to see.
     *
     * @return array{patients?: int, orders?: int, team?: int}
     */
    public function resolve(User $user, Tenant $tenant): array
    {
        $counters = [];

        if ($user->hasPermission(Permission::PatientsView)) {
            $counters['patients'] = Patient::query()->count();
        }

        if ($user->hasPermission(Permission::OrdersView)) {
            $counters['orders'] = Order::query()->count();
        }

        if ($user->hasPermission(Permission::UsersManage) && ! $tenant->plan->isSolo()) {
            $counters['team'] = $tenant->activeUsersCount();
        }

        return $counters;
    }
}
