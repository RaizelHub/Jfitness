import { usePage } from '@inertiajs/react';

import AppLogoIcon from '@/components/app-logo-icon';
import { cn } from '@/lib/utils';

export default function AppLogo({ className }: { className?: string }) {
    const { name } = usePage().props;

    return (
        <span
            className={cn(
                'inline-flex min-w-0 items-center gap-2.5',
                className,
            )}
        >
            <span className="flex size-8 shrink-0 items-center justify-center rounded-md bg-brand text-brand-foreground">
                <AppLogoIcon className="text-sm" />
            </span>
            <span className="truncate text-base leading-tight font-semibold tracking-tight">
                {name}
            </span>
        </span>
    );
}
