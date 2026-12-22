<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\User;
use App\Support\Shell\ShellCounters;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private readonly ShellCounters $counters) {}

    /**
     * Show the dashboard with the onboarding checklist for the user's laboratory.
     *
     * The shared counters are reloaded here because this page displays them.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $tenant = $user->tenant_id === null ? null : $user->tenant;

        return Inertia::render('dashboard', [
            'onboarding' => $tenant === null ? null : $this->onboardingChecklist($tenant),
            'counters' => $this->counters->prop($user, $tenant, fresh: true),
        ]);
    }

    /**
     * @return array{
     *     items: array<int, array{key: string, label: string, description: string, completed: bool}>,
     *     completed_count: int,
     *     total_count: int,
     *     is_complete: bool,
     * }
     */
    private function onboardingChecklist(Tenant $tenant): array
    {
        $plan = $tenant->plan;

        $items = [
            [
                'key' => 'create_laboratory',
                'label' => 'Create your laboratory',
                'description' => sprintf('Your laboratory workspace is ready on the %s plan.', $plan->name),
                'completed' => true,
            ],
            [
                'key' => 'starter_catalog',
                'label' => 'Review your starter catalog',
                'description' => 'Common tests, components, and reference ranges are ready to use.',
                'completed' => $tenant->labTests()->exists(),
            ],
        ];

        if (! $plan->isSolo()) {
            $items[] = [
                'key' => 'add_team_member',
                'label' => 'Invite a team member',
                'description' => 'Add a staff member to your laboratory workspace.',
                'completed' => $tenant->activeUsersCount() > 1,
            ];
        }

        $items[] = [
            'key' => 'register_patient',
            'label' => 'Register your first patient',
            'description' => 'Add a patient record before creating orders.',
            'completed' => $tenant->patients()->exists(),
        ];

        $items[] = [
            'key' => 'create_order',
            'label' => 'Create your first order',
            'description' => 'Create a laboratory order and invoice for a patient.',
            'completed' => $tenant->orders()->exists(),
        ];

        $completedCount = count(array_filter(
            $items,
            static fn (array $item): bool => $item['completed'],
        ));

        return [
            'items' => $items,
            'completed_count' => $completedCount,
            'total_count' => count($items),
            'is_complete' => $completedCount === count($items),
        ];
    }
}
