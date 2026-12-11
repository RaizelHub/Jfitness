import { usePage } from '@inertiajs/react';
import { cn } from '@/lib/utils';

export default function AppLogoIcon({ className }: { className?: string }) {
    const { brandMark } = usePage().props;

    return (
        <span
            aria-hidden="true"
            className={cn('font-bold tracking-tight', className)}
        >
            {brandMark}
        </span>
    );
}
