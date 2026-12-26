import { Deferred, Head, usePage } from '@inertiajs/react';
import { CounterCards, CounterCardsSkeleton } from '@/components/counter-cards';
import { PlaceholderPattern } from '@/components/ui/placeholder-pattern';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { dashboard } from '@/routes';

type OnboardingItem = {
    key: string;
    label: string;
    description: string;
    completed: boolean;
};

type OnboardingChecklist = {
    items: OnboardingItem[];
    completed_count: number;
    total_count: number;
    is_complete: boolean;
};

type Props = {
    onboarding: OnboardingChecklist | null;
};

export default function Dashboard({ onboarding }: Props) {
    const { counters } = usePage().props;

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <Deferred data="counters" fallback={<CounterCardsSkeleton />}>
                    {counters ? <CounterCards counters={counters} /> : null}
                </Deferred>
                {onboarding && (
                    <Card>
                        <CardHeader>
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div className="space-y-1">
                                    <CardTitle>Getting started</CardTitle>
                                    <CardDescription>
                                        Finish these steps to set up your
                                        laboratory.
                                    </CardDescription>
                                </div>
                                <Badge
                                    variant={
                                        onboarding.is_complete
                                            ? 'default'
                                            : 'secondary'
                                    }
                                >
                                    {onboarding.completed_count} of{' '}
                                    {onboarding.total_count} complete
                                </Badge>
                            </div>
                        </CardHeader>
                        <CardContent>
                            <ul className="divide-y">
                                {onboarding.items.map((item) => (
                                    <li
                                        key={item.key}
                                        className="flex items-start justify-between gap-4 py-3 first:pt-0 last:pb-0"
                                    >
                                        <div className="space-y-0.5">
                                            <p className="text-sm font-medium">
                                                {item.label}
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                {item.description}
                                            </p>
                                        </div>
                                        <Badge
                                            variant={
                                                item.completed
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                        >
                                            {item.completed ? 'Done' : 'To do'}
                                        </Badge>
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                )}
                <div className="grid auto-rows-min gap-4 md:grid-cols-3">
                    <div className="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        <PlaceholderPattern className="absolute inset-0 size-full stroke-neutral-900/20 dark:stroke-neutral-100/20" />
                    </div>
                    <div className="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        <PlaceholderPattern className="absolute inset-0 size-full stroke-neutral-900/20 dark:stroke-neutral-100/20" />
                    </div>
                    <div className="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        <PlaceholderPattern className="absolute inset-0 size-full stroke-neutral-900/20 dark:stroke-neutral-100/20" />
                    </div>
                </div>
                <div className="relative min-h-[100vh] flex-1 overflow-hidden rounded-xl border border-sidebar-border/70 md:min-h-min dark:border-sidebar-border">
                    <PlaceholderPattern className="absolute inset-0 size-full stroke-neutral-900/20 dark:stroke-neutral-100/20" />
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
