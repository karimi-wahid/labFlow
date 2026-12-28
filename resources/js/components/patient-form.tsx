import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import PatientController from '@/actions/App/Http/Controllers/Patients/PatientController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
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
import type { Patient, PatientGenderOption } from '@/types';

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

export default function PatientForm({ genders, patient }: Props) {
    const isEditing = patient !== undefined;
    const form = useForm({
        full_name: patient?.full_name ?? '',
        phone: patient?.phone ?? '',
        gender: patient?.gender ?? '',
        age_years:
            patient?.age_years !== null && patient?.age_years !== undefined
                ? String(patient.age_years)
                : '',
        date_of_birth: patient?.date_of_birth ?? '',
        address: patient?.address ?? '',
        notes: patient?.notes ?? '',
    });

    function handleSubmit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        if (patient) {
            form.put(PatientController.update.url(patient.id), {
                preserveScroll: true,
            });

            return;
        }

        form.post(PatientController.store.url(), {
            preserveScroll: true,
        });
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
                            onChange={(event) =>
                                form.setData('age_years', event.target.value)
                            }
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
