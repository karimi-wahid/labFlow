export type TestCategory = {
    id: number;
    name: string;
    sort_order: number;
    is_active: boolean;
    tests_count: number;
};

export type CategoryOption = {
    id: number;
    name: string;
    is_active: boolean;
};

export type SampleType =
    | 'blood'
    | 'serum'
    | 'plasma'
    | 'urine'
    | 'stool'
    | 'swab'
    | 'other';

export type SampleTypeOption = {
    value: SampleType;
    label: string;
};

export type InputType = 'numeric' | 'text' | 'select';

export type InputTypeOption = {
    value: InputType;
    label: string;
};

export type ReferenceRangeGender = 'any' | 'male' | 'female';

export type GenderOption = {
    value: ReferenceRangeGender;
    label: string;
};

export type ReferenceRange = {
    id: number;
    gender: ReferenceRangeGender;
    age_min_months: number | null;
    age_max_months: number | null;
    low: string | null;
    high: string | null;
    critical_low: string | null;
    critical_high: string | null;
    text_range: string | null;
};

export type LabTestComponent = {
    id: number;
    lab_test_id: number;
    name: string;
    unit: string | null;
    input_type: InputType;
    input_type_label: string;
    options: string[] | null;
    normal_value: string | null;
    is_required: boolean;
    sort_order: number;
    reference_ranges: ReferenceRange[];
};

export type LabTestComponentListItem = LabTestComponent & {
    results_count: number;
};

export type LabTest = {
    id: number;
    code: string;
    name: string;
    test_category_id: number;
    category_name: string | null;
    sample_type: SampleType;
    sample_type_label: string;
    method: string | null;
    price_minor: number;
    price: string;
    price_formatted: string;
    turnaround_hours: number | null;
    is_active: boolean;
    sort_order: number;
};

export type LabTestFilters = {
    search: string;
    category: string;
    status: '' | 'active' | 'inactive';
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
};
