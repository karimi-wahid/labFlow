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
import { index, show } from '@/routes/patients';
import type { Patient } from '@/types';

type Props = {
    patient: Patient;
};

function formatAge(ageYears: number | null): string {
    if (ageYears === null) {
        return 'Not provided';
    }

    return `${ageYears} ${ageYears === 1 ? 'year' : 'years'}`;
}

export default function PatientProfile({ patient }: Props) {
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

                    <Button variant="outline" asChild>
                        <Link href={index()} data-test="back-to-patients">
                            Back to patients
                        </Link>
                    </Button>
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
