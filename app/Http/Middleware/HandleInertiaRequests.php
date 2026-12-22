<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\Navigation\NavigationBuilder;
use App\Support\Shell\ShellCounters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    public function __construct(
        private readonly NavigationBuilder $navigation,
        private readonly ShellCounters $counters,
    ) {}

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $authenticatedUser = $request->user();
        $user = $authenticatedUser instanceof User ? $authenticatedUser : null;

        if ($user !== null && ! $user->isPlatformAdmin()) {
            $user->loadMissing(['tenant.plan']);
        }

        $tenant = $user === null || $user->isPlatformAdmin() ? null : $user->tenant;
        $plan = $tenant?->plan;

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user === null ? null : [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                    'role' => $user->role?->value,
                    'role_label' => $user->role?->label(),
                    'is_owner' => $user->is_owner,
                    'is_platform_admin' => $user->is_platform_admin,
                    'permissions' => $user->permissionValues(),
                    'created_at' => $user->created_at?->toIso8601String(),
                    'updated_at' => $user->updated_at?->toIso8601String(),
                ],
            ],
            'tenant' => $tenant === null ? null : [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'logo' => $tenant->logo_path === null
                    ? null
                    : Storage::disk('public')->url($tenant->logo_path),
                'status' => $tenant->status->value,
            ],
            'plan' => $plan === null ? null : [
                'slug' => $plan->slug,
                'name' => $plan->name,
                'seats' => $plan->max_users,
                'roles' => array_map(
                    static fn (UserRole $role): array => [
                        'value' => $role->value,
                        'label' => $role->label(),
                    ],
                    UserRole::assignableForPlan($plan),
                ),
            ],
            'navigation' => $this->navigation->main($user, $plan),
            'counters' => $this->counters->prop($user, $tenant),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
