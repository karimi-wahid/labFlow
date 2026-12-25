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
