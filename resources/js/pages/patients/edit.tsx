import { Head } from '@inertiajs/react';
import PatientForm from '@/components/patient-form';
import { edit, index, show } from '@/routes/patients';
import type { Patient, PatientGenderOption } from '@/types';

type Props = {
    patient: Patient;
    genders: PatientGenderOption[];
};

export default function EditPatient({ patient, genders }: Props) {
    return (
        <>
            <Head title={`Edit ${patient.full_name}`} />

            <div className="px-4 py-6">
                <PatientForm genders={genders} patient={patient} />
            </div>
        </>
    );
}

EditPatient.layout = (props: Props) => ({
    breadcrumbs: [
        {
            title: 'Patients',
            href: index(),
        },
        {
            title: props.patient.full_name,
            href: show(props.patient.id),
        },
        {
            title: 'Edit',
            href: edit(props.patient.id),
        },
    ],
});
