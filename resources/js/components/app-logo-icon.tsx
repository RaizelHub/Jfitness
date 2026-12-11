import { cn } from '@/lib/utils';

export default function AppLogoIcon({ className }: { className?: string }) {
    return (
        <span
            aria-hidden="true"
            className={cn('font-bold tracking-tight', className)}
        >
            JF
        </span>
    );
}
