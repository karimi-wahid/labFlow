export type PatientGender = 'male' | 'female';

export type PatientGenderOption = {
    value: PatientGender;
    label: string;
};

export type Patient = {
    id: number;
    patient_code: string;
    full_name: string;
    phone: string | null;
    gender: PatientGender | null;
    gender_label: string | null;
    age_years: number | null;
    age_months: number | null;
    date_of_birth: string | null;
    address: string | null;
    notes: string | null;
    created_at: string | null;
};

export type PatientListItem = {
    id: number;
    patient_code: string;
    full_name: string;
    phone: string | null;
    gender: PatientGender | null;
    gender_label: string | null;
    age_years: number | null;
    last_visit_at: string | null;
};

export type PatientDirectoryFilters = {
    search: string;
    gender: '' | PatientGender;
};

export type PatientDuplicateWarning = {
    phone: string;
    patients: PatientListItem[];
};
