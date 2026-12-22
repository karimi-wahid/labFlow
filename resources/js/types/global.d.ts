import type { Auth } from '@/types/auth';
import type { DashboardCounters } from '@/types/counters';
import type { FlashData } from '@/types/flash';
import type { NavigationItem } from '@/types/navigation';
import type { Plan } from '@/types/plan';
import type { Tenant } from '@/types/tenant';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        flashDataType: FlashData;
        sharedPageProps: {
            name: string;
            auth: Auth;
            tenant: Tenant | null;
            plan: Plan | null;
            navigation: NavigationItem[];
            counters?: DashboardCounters | null;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
