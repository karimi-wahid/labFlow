import { Link, useForm, usePage } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
import type { FormEvent } from 'react';
import PatientController from '@/actions/App/Http/Controllers/Patients/PatientController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { index, show } from '@/routes/patients';
import type { Patient, PatientGenderOption, PatientListItem } from '@/types';

type Props = {
    genders: PatientGenderOption[];
    patient?: Patient;
};

/**
 * Whole years between a YYYY-MM-DD date of birth and today, or null when the date is incomplete or in the future.
 */
function ageFromDateOfBirth(dateOfBirth: string): number | null {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(dateOfBirth);

    if (match === null) {
        return null;
    }

    const [year, month, day] = match.slice(1).map(Number);
    const today = new Date();
    let age = today.getFullYear() - year;

    if (
        today.getMonth() + 1 < month ||
        (today.getMonth() + 1 === month && today.getDate() < day)
    ) {
        age -= 1;
    }

    return age >= 0 ? age : null;
}

function formatDuplicateDetails(patient: PatientListItem): string {
    const parts: string[] = [patient.patient_code];

    if (patient.age_years !== null) {
        parts.push(
            `${patient.age_years} ${patient.age_years === 1 ? 'year' : 'years'}`,
        );
    }

    if (patient.gender_label !== null) {
        parts.push(patient.gender_label);
    }

    return parts.join(' · ');
}

export default function PatientForm({ genders, patient }: Props) {
    const isEditing = patient !== undefined;
    const duplicateWarning = usePage().flash.duplicate_warning;
    const form = useForm({
        full_name: patient?.full_name ?? '',
        phone: patient?.phone ?? '',
        gender: patient?.gender ?? '',
        age_years:
            patient?.age_years !== null && patient?.age_years !== undefined
                ? String(patient.age_years)
                : '',
        age_months:
            patient?.age_months !== null && patient?.age_months !== undefined
                ? String(patient.age_months)
                : '',
        date_of_birth: patient?.date_of_birth ?? '',
        address: patient?.address ?? '',
        notes: patient?.notes ?? '',
    });
    const needsAgeMonths =
        form.data.age_years === '0' && form.data.date_of_birth === '';

    function submitPatient(confirmDuplicate = false): void {
        if (patient) {
            form.put(PatientController.update.url(patient.id), {
                preserveScroll: true,
            });

            return;
        }

        form.transform((data) =>
            confirmDuplicate ? { ...data, confirm_duplicate: true } : data,
        );

        form.post(PatientController.store.url(), {
            preserveScroll: true,
        });
    }

    function handleSubmit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        submitPatient();
    }

    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title={isEditing ? 'Edit patient' : 'Register patient'}
                description={
                    isEditing
                        ? "Update the patient's details. Their patient code and order history stay the same."
                        : "Record the patient's details and assign their laboratory code."
                }
            />

            {!isEditing &&
                duplicateWarning &&
                duplicateWarning.patients.length > 0 && (
                    <Alert className="border-amber-500/60 bg-amber-50 text-amber-950 dark:border-amber-500/40 dark:bg-amber-950/40 dark:text-amber-50 [&>svg]:text-amber-600 dark:[&>svg]:text-amber-400">
                        <TriangleAlert />

                        <AlertTitle>Possible duplicate patient</AlertTitle>

                        <AlertDescription className="w-full text-amber-900/80 dark:text-amber-100/80">
                            <div className="w-full space-y-3">
                                <p>
                                    Existing patients already use the phone
                                    number{' '}
                                    <span className="font-medium text-foreground">
                                        {duplicateWarning.phone}
                                    </span>
                                    . Open one of their profiles, or continue
                                    registering a new patient.
                                </p>

                                <ul className="divide-y divide-amber-500/20 rounded-md border border-amber-500/30 bg-background/70">
                                    {duplicateWarning.patients.map(
                                        (duplicate) => (
                                            <li
                                                key={duplicate.id}
                                                className="flex flex-wrap items-center justify-between gap-3 px-3 py-2"
                                            >
                                                <div className="min-w-0">
                                                    <p className="font-medium text-foreground">
                                                        {duplicate.full_name}
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        {formatDuplicateDetails(
                                                            duplicate,
                                                        )}
                                                        {duplicate.phone !==
                                                        null
                                                            ? ` · ${duplicate.phone}`
                                                            : ''}
                                                    </p>
                                                </div>

                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link
                                                        href={show(
                                                            duplicate.id,
                                                        )}
                                                        data-test="open-duplicate-patient"
                                                    >
                                                        Open patient
                                                    </Link>
                                                </Button>
                                            </li>
                                        ),
                                    )}
                                </ul>

                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={() => submitPatient(true)}
                                    disabled={form.processing}
                                    data-test="continue-duplicate-registration"
                                >
                                    Continue registering new patient
                                </Button>
                            </div>
                        </AlertDescription>
                    </Alert>
                )}

            <form onSubmit={handleSubmit} className="space-y-6">
                <div className="grid gap-6 md:grid-cols-2">
                    <div className="grid gap-2">
                        <Label htmlFor="full_name">Full name</Label>

                        <Input
                            id="full_name"
                            name="full_name"
                            value={form.data.full_name}
                            onChange={(event) =>
                                form.setData('full_name', event.target.value)
                            }
                            className="mt-1 block w-full"
                            placeholder="e.g. Ahmad Wali"
                            autoComplete="name"
                            maxLength={255}
                            required
                            autoFocus
                        />

                        <InputError
                            className="mt-2"
                            message={form.errors.full_name}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="phone">Phone</Label>

                        <Input
                            id="phone"
                            name="phone"
                            type="tel"
                            value={form.data.phone}
                            onChange={(event) =>
                                form.setData('phone', event.target.value)
                            }
                            className="mt-1 block w-full"
                            placeholder="070 000 0001"
                            autoComplete="tel"
                            maxLength={32}
                            required
                        />

                        <p className="text-sm text-muted-foreground">
                            Afghan or international numbers are stored in
                            international format.
                        </p>

                        <InputError
                            className="mt-2"
                            message={form.errors.phone}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="gender">Gender</Label>

                        <Select
                            value={form.data.gender}
                            onValueChange={(value) =>
                                form.setData('gender', value)
                            }
                        >
                            <SelectTrigger id="gender" className="mt-1 w-full">
                                <SelectValue placeholder="Select a gender" />
                            </SelectTrigger>

                            <SelectContent>
                                {genders.map((gender) => (
                                    <SelectItem
                                        key={gender.value}
                                        value={gender.value}
                                    >
                                        {gender.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <InputError
                            className="mt-2"
                            message={form.errors.gender}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="age_years">Age (years)</Label>

                        <Input
                            id="age_years"
                            name="age_years"
                            type="number"
                            inputMode="numeric"
                            min={0}
                            max={120}
                            step={1}
                            value={form.data.age_years}
                            onChange={(event) => {
                                const ageYears = event.target.value;

                                form.setData((data) => ({
                                    ...data,
                                    age_years: ageYears,
                                    age_months:
                                        ageYears === '0' ? data.age_months : '',
                                }));
                            }}
                            className="mt-1 block w-full max-w-40"
                            placeholder="0–120"
                            required
                        />

                        <p className="text-sm text-muted-foreground">
                            Enter the age in whole years, from 0 to 120.
                        </p>

                        <InputError
                            className="mt-2"
                            message={form.errors.age_years}
                        />
                    </div>

                    {needsAgeMonths && (
                        <div className="grid gap-2">
                            <Label htmlFor="age_months">Age (months)</Label>

                            <Input
                                id="age_months"
                                name="age_months"
                                type="number"
                                inputMode="numeric"
                                min={0}
                                max={11}
                                step={1}
                                value={form.data.age_months}
                                onChange={(event) =>
                                    form.setData(
                                        'age_months',
                                        event.target.value,
                                    )
                                }
                                className="mt-1 block w-full max-w-40"
                                placeholder="0–11"
                                required
                            />

                            <p className="text-sm text-muted-foreground">
                                Required for patients under one year without a
                                date of birth.
                            </p>

                            <InputError
                                className="mt-2"
                                message={form.errors.age_months}
                            />
                        </div>
                    )}

                    <div className="grid gap-2">
                        <Label htmlFor="date_of_birth">Date of birth</Label>

                        <Input
                            id="date_of_birth"
                            name="date_of_birth"
                            type="date"
                            value={form.data.date_of_birth}
                            onChange={(event) => {
                                const dateOfBirth = event.target.value;
                                const age = ageFromDateOfBirth(dateOfBirth);

                                form.setData((data) => ({
                                    ...data,
                                    date_of_birth: dateOfBirth,
                                    age_years:
                                        age === null
                                            ? data.age_years
                                            : String(age),
                                    age_months:
                                        dateOfBirth === ''
                                            ? data.age_months
                                            : '',
                                }));
                            }}
                            className="mt-1 block w-full max-w-56"
                        />

                        <p className="text-sm text-muted-foreground">
                            Optional. Fills in the age when set.
                        </p>

                        <InputError
                            className="mt-2"
                            message={form.errors.date_of_birth}
                        />
                    </div>
                </div>

                <div className="grid gap-6 md:grid-cols-2">
                    <div className="grid gap-2">
                        <Label htmlFor="address">Address</Label>

                        <Textarea
                            id="address"
                            name="address"
                            value={form.data.address}
                            onChange={(event) =>
                                form.setData('address', event.target.value)
                            }
                            className="mt-1 min-h-20"
                            rows={3}
                            autoComplete="street-address"
                            placeholder="Street, district, city"
                            maxLength={1000}
                        />

                        <InputError
                            className="mt-2"
                            message={form.errors.address}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="notes">Notes</Label>

                        <Textarea
                            id="notes"
                            name="notes"
                            value={form.data.notes}
                            onChange={(event) =>
                                form.setData('notes', event.target.value)
                            }
                            className="mt-1 min-h-20"
                            rows={3}
                            placeholder="Optional clinical or administrative notes"
                            maxLength={2000}
                        />

                        <InputError
                            className="mt-2"
                            message={form.errors.notes}
                        />
                    </div>
                </div>

                <div className="flex flex-wrap items-center gap-3">
                    <Button
                        type="submit"
                        disabled={form.processing}
                        data-test="save-patient-button"
                    >
                        {form.processing
                            ? isEditing
                                ? 'Saving...'
                                : 'Registering...'
                            : isEditing
                              ? 'Save changes'
                              : 'Register patient'}
                    </Button>

                    <Button type="button" variant="outline" asChild>
                        <Link href={isEditing ? show(patient.id) : index()}>
                            Cancel
                        </Link>
                    </Button>
                </div>
            </form>
        </div>
    );
}
