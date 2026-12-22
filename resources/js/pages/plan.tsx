import { Head, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import { plan as planRoute } from '@/routes';

export default function Plan() {
    const { plan } = usePage().props;

    if (!plan) {
        return null;
    }

    return (
        <>
            <Head title="Plan" />
            <div className="px-4 py-6">
                <Heading
                    title="Plan"
                    description="Your laboratory's current subscription and seat allowance."
                />
                <Card>
                    <CardHeader>
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div className="space-y-1">
                                <CardTitle>{plan.name}</CardTitle>
                                <CardDescription>
                                    Seats and roles included in your
                                    subscription.
                                </CardDescription>
                            </div>
                            <Badge>
                                {plan.seats}{' '}
                                {plan.seats === 1 ? 'seat' : 'seats'}
                            </Badge>
                        </div>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <Separator />
                        <div className="space-y-2">
                            <h2 className="text-sm font-medium">
                                Allowed roles
                            </h2>
                            <div className="flex flex-wrap gap-2">
                                {plan.roles.map((role) => (
                                    <Badge key={role.value} variant="outline">
                                        {role.label}
                                    </Badge>
                                ))}
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

Plan.layout = {
    breadcrumbs: [
        {
            title: 'Plan',
            href: planRoute(),
        },
    ],
};
