export type TenantStatus = 'active' | 'suspended';

export type Tenant = {
    id: number;
    name: string;
    slug: string;
    logo: string | null;
    status: TenantStatus;
};
