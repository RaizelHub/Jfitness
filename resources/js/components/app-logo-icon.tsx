import { brand } from '@/lib/brand';
import { cn } from '@/lib/utils';

export default function AppLogoIcon({ className }: { className?: string }) {
    return (
        <img
            src={brand.assets.mark}
            alt=""
            width={256}
            height={203}
            className={cn('size-8 shrink-0 bg-black object-contain', className)}
        />
    );
}
