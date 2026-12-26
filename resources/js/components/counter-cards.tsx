import {
    Card,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import type { DashboardCounters } from '@/types';

const counterCards: Array<{ key: keyof DashboardCounters; label: string }> = [
    { key: 'patients', label: 'Patients' },
    { key: 'orders', label: 'Orders' },
    { key: 'team', label: 'Team members' },
];

export function CounterCardsSkeleton() {
    return (
        <div className="grid gap-4 md:grid-cols-3">
            {counterCards.map((card) => (
                <Card key={card.key}>
                    <CardHeader>
                        <Skeleton className="h-4 w-24" />
                        <Skeleton className="h-8 w-16" />
                    </CardHeader>
                </Card>
            ))}
        </div>
    );
}

export function CounterCards({ counters }: { counters: DashboardCounters }) {
    const visibleCards = counterCards.filter(
        (card) => counters[card.key] !== undefined,
    );

    if (visibleCards.length === 0) {
        return null;
    }

    return (
        <div className="grid gap-4 md:grid-cols-3">
            {visibleCards.map((card) => (
                <Card key={card.key}>
                    <CardHeader>
                        <CardDescription>{card.label}</CardDescription>
                        <CardTitle className="text-2xl tabular-nums">
                            {counters[card.key]}
                        </CardTitle>
                    </CardHeader>
                </Card>
            ))}
        </div>
    );
}
