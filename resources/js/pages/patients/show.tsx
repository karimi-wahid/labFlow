import { Head, Link } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { create as createOrder } from '@/routes/orders';
import { edit, index, show } from '@/routes/patients';
import type { OrderHistoryItem, OrderStatus, Patient } from '@/types';

type Props = {
    patient: Patient;
    orders: OrderHistoryItem[];
    orders_total: number;
    can: {
        update: boolean;
        create_order: boolean;
    };
};

type BadgeVariant = 'default' | 'secondary' | 'destructive' | 'outline';

function formatAge(ageYears: number | null): string {
    if (ageYears === null) {
        return 'Not provided';
    }

    return `${ageYears} ${ageYears === 1 ? 'year' : 'years'}`;
}

function formatOrderDate(createdAt: string | null): string {
    if (createdAt === null) {
        return '—';
    }

    const date = new Date(createdAt);

    if (Number.isNaN(date.getTime())) {
        return '—';
    }

    return new Intl.DateTimeFormat('en-GB', { dateStyle: 'medium' }).format(
        date,
    );
}

function orderStatusVariant(status: OrderStatus): BadgeVariant {
    switch (status) {
        case 'completed':
            return 'default';
        case 'cancelled':
            return 'destructive';
        case 'in_progress':
            return 'secondary';
        case 'pending':
            return 'outline';
    }
}

export default function PatientProfile({
    patient,
    orders,
    orders_total: ordersTotal,
    can,
}: Props) {
    const details = [
        { label: 'Phone', value: patient.phone ?? 'Not provided' },
        { label: 'Gender', value: patient.gender_label ?? 'Not provided' },
        { label: 'Age', value: formatAge(patient.age_years) },
        {
            label: 'Date of birth',
            value: patient.date_of_birth ?? 'Not provided',
        },
        { label: 'Address', value: patient.address ?? 'Not provided' },
        { label: 'Notes', value: patient.notes ?? 'Not provided' },
    ];

    return (
        <>
            <Head title={patient.full_name} />

            <div className="space-y-6 px-4 py-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <header className="space-y-1">
                        <div className="flex flex-wrap items-center gap-2">
                            <h1 className="text-xl font-semibold tracking-tight">
                                {patient.full_name}
                            </h1>

                            <Badge variant="outline" className="font-mono">
                                {patient.patient_code}
                            </Badge>
                        </div>

                        <p className="text-sm text-muted-foreground">
                            Patient profile
                        </p>
                    </header>

                    <div className="flex flex-wrap items-center gap-2">
                        <Button variant="outline" asChild>
                            <Link href={index()} data-test="back-to-patients">
                                Back to patients
                            </Link>
                        </Button>

                        {can.update && (
                            <Button variant="outline" asChild>
                                <Link
                                    href={edit(patient.id)}
                                    data-test="edit-patient"
                                >
                                    Edit patient
                                </Link>
                            </Button>
                        )}

                        {can.create_order && (
                            <Button asChild>
                                <Link
                                    href={createOrder({
                                        query: { patient: patient.id },
                                    })}
                                    data-test="new-order"
                                >
                                    New order
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Demographics</CardTitle>
                        <CardDescription>
                            Registration details for this patient.
                        </CardDescription>
                    </CardHeader>

                    <CardContent>
                        <dl className="grid gap-4 sm:grid-cols-2">
                            {details.map((detail) => (
                                <div key={detail.label} className="space-y-1">
                                    <dt className="text-sm font-medium text-muted-foreground">
                                        {detail.label}
                                    </dt>

                                    <dd className="text-sm whitespace-pre-line">
                                        {detail.value}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Order history</CardTitle>
                        <CardDescription>
                            {ordersTotal > orders.length
                                ? `Showing the latest ${orders.length} of ${ordersTotal} orders for this patient.`
                                : 'Laboratory orders for this patient, newest first.'}
                        </CardDescription>
                    </CardHeader>

                    <CardContent>
                        {orders.length === 0 ? (
                            <div className="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">
                                <p className="font-medium text-foreground">
                                    No orders yet
                                </p>
                                <p className="mt-1">
                                    {can.create_order
                                        ? 'Create a new order to start recording orders for this patient.'
                                        : 'Orders will appear here once one is created.'}
                                </p>
                            </div>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-sm">
                                    <thead>
                                        <tr className="border-b text-left text-muted-foreground">
                                            <th className="py-2 pr-4 font-medium">
                                                Number
                                            </th>
                                            <th className="py-2 pr-4 font-medium">
                                                Date
                                            </th>
                                            <th className="py-2 pr-4 font-medium">
                                                Status
                                            </th>
                                            <th className="py-2 pr-4 text-right font-medium">
                                                Total
                                            </th>
                                            <th className="py-2 pr-4 text-right font-medium">
                                                Balance
                                            </th>
                                            <th className="py-2 text-right font-medium">
                                                Report
                                            </th>
                                        </tr>
                                    </thead>

                                    <tbody className="divide-y">
                                        {orders.map((order) => (
                                            <tr key={order.id}>
                                                <td className="py-3 pr-4 font-mono font-medium">
                                                    {order.order_number}
                                                </td>
                                                <td className="py-3 pr-4">
                                                    {order.created_at ===
                                                    null ? (
                                                        '—'
                                                    ) : (
                                                        <time
                                                            dateTime={
                                                                order.created_at
                                                            }
                                                        >
                                                            {formatOrderDate(
                                                                order.created_at,
                                                            )}
                                                        </time>
                                                    )}
                                                </td>
                                                <td className="py-3 pr-4">
                                                    <Badge
                                                        variant={orderStatusVariant(
                                                            order.status,
                                                        )}
                                                    >
                                                        {order.status_label}
                                                    </Badge>
                                                </td>
                                                <td className="py-3 pr-4 text-right whitespace-nowrap">
                                                    {order.total_formatted ??
                                                        '—'}
                                                </td>
                                                <td className="py-3 pr-4 text-right whitespace-nowrap">
                                                    {order.balance_formatted ??
                                                        '—'}
                                                </td>
                                                <td className="py-3 text-right">
                                                    {order.report_url ===
                                                    null ? (
                                                        <span className="text-muted-foreground">
                                                            —
                                                        </span>
                                                    ) : (
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            asChild
                                                        >
                                                            <Link
                                                                href={
                                                                    order.report_url
                                                                }
                                                                data-test="view-report"
                                                            >
                                                                View report
                                                            </Link>
                                                        </Button>
                                                    )}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

PatientProfile.layout = (props: Props) => ({
    breadcrumbs: [
        {
            title: 'Patients',
            href: index(),
        },
        {
            title: props.patient.full_name,
            href: show(props.patient.id),
        },
    ],
});
