import { Head, Link, router } from '@inertiajs/react';
import { Search, UserPlus, X } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { usePermissions } from '@/hooks/use-permissions';
import { create, index, show } from '@/routes/patients';
import type {
    Paginated,
    PatientDirectoryFilters,
    PatientGender,
    PatientGenderOption,
    PatientListItem,
} from '@/types';

type Props = {
    patients: Paginated<PatientListItem>;
    genders: PatientGenderOption[];
    filters: PatientDirectoryFilters;
};

type GenderFilter = 'all' | PatientGender;

function paginationLabel(label: string): string {
    return label.replace('&laquo;', '«').replace('&raquo;', '»');
}

function formatAgeAndGender(patient: PatientListItem): string {
    const parts: string[] = [];

    if (patient.age_years !== null) {
        parts.push(
            `${patient.age_years} ${patient.age_years === 1 ? 'year' : 'years'}`,
        );
    }

    if (patient.gender_label !== null) {
        parts.push(patient.gender_label);
    }

    return parts.length > 0 ? parts.join(' · ') : '—';
}

function formatLastVisit(lastVisitAt: string | null): string {
    if (lastVisitAt === null) {
        return '—';
    }

    const date = new Date(lastVisitAt);

    if (Number.isNaN(date.getTime())) {
        return '—';
    }

    return new Intl.DateTimeFormat('en-GB', { dateStyle: 'medium' }).format(
        date,
    );
}

export default function PatientsIndex({ patients, genders, filters }: Props) {
    const canRegisterPatients = usePermissions().includes('patients.create');
    const [search, setSearch] = useState(filters.search);
    const [gender, setGender] = useState<GenderFilter>(
        filters.gender === '' ? 'all' : filters.gender,
    );

    const hasActiveFilters = filters.search !== '' || filters.gender !== '';

    function applyFilters(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        router.get(
            index.url(),
            {
                ...(search.trim() !== '' ? { search: search.trim() } : {}),
                ...(gender !== 'all' ? { gender } : {}),
            },
            {
                preserveScroll: true,
                preserveState: true,
                replace: true,
            },
        );
    }

    function clearFilters(): void {
        setSearch('');
        setGender('all');

        router.get(
            index.url(),
            {},
            { preserveScroll: true, preserveState: true },
        );
    }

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
                            Find a patient by name, phone, or code, or register
                            a new patient.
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
                    <CardHeader>
                        <CardTitle>Find patients</CardTitle>
                        <CardDescription>
                            Search by name, phone, or code and narrow the list
                            by gender.
                        </CardDescription>
                    </CardHeader>

                    <CardContent>
                        <form
                            onSubmit={applyFilters}
                            className="grid gap-4 md:grid-cols-2 lg:grid-cols-4 lg:items-end"
                        >
                            <div className="grid gap-2 lg:col-span-2">
                                <Label htmlFor="search">Search</Label>

                                <div className="relative">
                                    <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />

                                    <Input
                                        id="search"
                                        name="search"
                                        value={search}
                                        onChange={(event) =>
                                            setSearch(event.target.value)
                                        }
                                        className="pl-8"
                                        placeholder="Name, phone, or patient code"
                                        autoComplete="off"
                                    />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="gender">Gender</Label>

                                <Select
                                    value={gender}
                                    onValueChange={(value) =>
                                        setGender(value as GenderFilter)
                                    }
                                >
                                    <SelectTrigger
                                        id="gender"
                                        className="w-full"
                                    >
                                        <SelectValue placeholder="All genders" />
                                    </SelectTrigger>

                                    <SelectContent>
                                        <SelectItem value="all">
                                            All genders
                                        </SelectItem>

                                        {genders.map((option) => (
                                            <SelectItem
                                                key={option.value}
                                                value={option.value}
                                            >
                                                {option.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="flex flex-wrap items-center gap-2">
                                <Button type="submit" data-test="apply-filters">
                                    Apply filters
                                </Button>

                                {hasActiveFilters && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={clearFilters}
                                        data-test="clear-filters"
                                    >
                                        <X />
                                        Clear
                                    </Button>
                                )}
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Patient directory</CardTitle>
                        <CardDescription>
                            {patients.total === 0
                                ? hasActiveFilters
                                    ? 'No patients match this view.'
                                    : 'No patients registered yet.'
                                : `${patients.total} ${
                                      patients.total === 1
                                          ? 'patient'
                                          : 'patients'
                                  } sorted newest first.`}
                        </CardDescription>
                    </CardHeader>

                    <CardContent>
                        {patients.data.length === 0 ? (
                            <div className="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">
                                {hasActiveFilters ? (
                                    <>
                                        <p className="font-medium text-foreground">
                                            No patients match these filters
                                        </p>
                                        <p className="mt-1">
                                            Try another name, phone, or code, or
                                            clear the filters to see every
                                            patient.
                                        </p>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            className="mt-4"
                                            onClick={clearFilters}
                                        >
                                            Clear filters
                                        </Button>
                                    </>
                                ) : (
                                    <>
                                        <p className="font-medium text-foreground">
                                            No patients registered yet
                                        </p>
                                        <p className="mt-1">
                                            Register a patient to start building
                                            the directory.
                                        </p>
                                        {canRegisterPatients && (
                                            <Button
                                                variant="outline"
                                                className="mt-4"
                                                asChild
                                            >
                                                <Link href={create()}>
                                                    Register patient
                                                </Link>
                                            </Button>
                                        )}
                                    </>
                                )}
                            </div>
                        ) : (
                            <div className="space-y-4">
                                <div className="overflow-x-auto">
                                    <table className="w-full text-sm">
                                        <thead>
                                            <tr className="border-b text-left text-muted-foreground">
                                                <th className="py-2 pr-4 font-medium">
                                                    Code
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    Name
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    Age / Gender
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    Phone
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    Last visit
                                                </th>
                                            </tr>
                                        </thead>

                                        <tbody className="divide-y">
                                            {patients.data.map((patient) => (
                                                <tr key={patient.id}>
                                                    <td className="py-3 pr-4 font-mono font-medium">
                                                        {patient.patient_code}
                                                    </td>
                                                    <td className="py-3 pr-4 font-medium">
                                                        <Link
                                                            href={show(
                                                                patient.id,
                                                            )}
                                                            className="hover:underline"
                                                        >
                                                            {patient.full_name}
                                                        </Link>
                                                    </td>
                                                    <td className="py-3 pr-4">
                                                        {formatAgeAndGender(
                                                            patient,
                                                        )}
                                                    </td>
                                                    <td className="py-3 pr-4">
                                                        {patient.phone ?? '—'}
                                                    </td>
                                                    <td className="py-3 pr-4">
                                                        {patient.last_visit_at ===
                                                        null ? (
                                                            '—'
                                                        ) : (
                                                            <time
                                                                dateTime={
                                                                    patient.last_visit_at
                                                                }
                                                            >
                                                                {formatLastVisit(
                                                                    patient.last_visit_at,
                                                                )}
                                                            </time>
                                                        )}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>

                                <div className="flex flex-wrap items-center justify-between gap-3 border-t pt-4 text-sm">
                                    <p className="text-muted-foreground">
                                        Showing {patients.from ?? 0}–
                                        {patients.to ?? 0} of {patients.total}{' '}
                                        {patients.total === 1
                                            ? 'patient'
                                            : 'patients'}
                                    </p>

                                    {patients.last_page > 1 && (
                                        <nav
                                            className="flex flex-wrap items-center gap-1"
                                            aria-label="Pagination"
                                        >
                                            {patients.links.map((link, i) =>
                                                link.url === null ? (
                                                    <Button
                                                        key={`${link.label}-${i}`}
                                                        variant="outline"
                                                        size="sm"
                                                        disabled
                                                    >
                                                        {paginationLabel(
                                                            link.label,
                                                        )}
                                                    </Button>
                                                ) : (
                                                    <Button
                                                        key={`${link.label}-${i}`}
                                                        variant={
                                                            link.active
                                                                ? 'default'
                                                                : 'outline'
                                                        }
                                                        size="sm"
                                                        asChild
                                                    >
                                                        <Link
                                                            href={link.url}
                                                            preserveScroll
                                                        >
                                                            {paginationLabel(
                                                                link.label,
                                                            )}
                                                        </Link>
                                                    </Button>
                                                ),
                                            )}
                                        </nav>
                                    )}
                                </div>
                            </div>
                        )}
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
