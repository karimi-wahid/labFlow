import { usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Badge } from '@/components/ui/badge';

export default function AppLogo() {
    const { name, tenant, plan } = usePage().props;
    const laboratoryName = tenant?.name ?? name;

    return (
        <>
            <div className="flex aspect-square size-8 shrink-0 items-center justify-center overflow-hidden rounded-md bg-sidebar-primary text-sidebar-primary-foreground">
                {tenant?.logo ? (
                    <img
                        src={tenant.logo}
                        alt={laboratoryName}
                        className="size-full object-cover"
                    />
                ) : (
                    <AppLogoIcon className="size-5 fill-current text-white dark:text-black" />
                )}
            </div>
            <div className="ml-1 grid min-w-0 flex-1 text-left text-sm">
                <span className="truncate leading-tight font-semibold">
                    {laboratoryName}
                </span>
                {plan && (
                    <Badge
                        variant="secondary"
                        className="mt-0.5 w-fit px-1.5 py-0 text-[10px] leading-tight font-medium"
                    >
                        {plan.name}
                    </Badge>
                )}
            </div>
        </>
    );
}
