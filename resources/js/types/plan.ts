import type { UserRole } from '@/types/auth';

export type PlanRole = {
    value: UserRole;
    label: string;
};

export type Plan = {
    slug: string;
    name: string;
    seats: number;
    roles: PlanRole[];
};
