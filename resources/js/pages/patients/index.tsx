import { Head, Link } from '@inertiajs/react';
import { UserPlus } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { usePermissions } from '@/hooks/use-permissions';
import { create, index } from '@/routes/patients';

export default function PatientsIndex() {
    const canRegisterPatients = usePermissions().includes('patients.create');

    return (
        <>
            <Head title="Patients" />

            <div className="space-y-6 px-4 py-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <header className="space-y-0.5">
                        <h1 className="text-xl font-semibold tracking-tight">
                            Patients
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Register patients and open their profiles.
                        </p>
                    </header>

                    {canRegisterPatients && (
                        <Button asChild>
                            <Link
                                href={create()}
                                data-test="register-patient-button"
                            >
                                <UserPlus />
                                Register patient
                            </Link>
                        </Button>
                    )}
                </div>

                <Card>
                    <CardContent className="text-sm text-muted-foreground">
                        The patient directory is coming in a later release.
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

PatientsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Patients',
            href: index(),
        },
    ],
};
