import { brand } from '@/lib/brand';
import { cn } from '@/lib/utils';

export default function AppLogo({ className }: { className?: string }) {
    return (
        <img
            src={brand.assets.logo}
            alt={brand.name}
            width={182}
            height={174}
            className={cn(
                'h-11 w-auto shrink-0 bg-black object-contain',
                className,
            )}
        />
    );
}
