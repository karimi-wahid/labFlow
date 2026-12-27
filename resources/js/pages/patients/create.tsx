import { Head } from '@inertiajs/react';
import PatientForm from '@/components/patient-form';
import { create, index } from '@/routes/patients';
import type { PatientGenderOption } from '@/types';

type Props = {
    genders: PatientGenderOption[];
};

export default function CreatePatient({ genders }: Props) {
    return (
        <>
            <Head title="Register patient" />

            <div className="px-4 py-6">
                <PatientForm genders={genders} />
            </div>
        </>
    );
}

CreatePatient.layout = {
    breadcrumbs: [
        {
            title: 'Patients',
            href: index(),
        },
        {
            title: 'Register patient',
            href: create(),
        },
    ],
};
