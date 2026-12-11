import type { LucideIcon } from 'lucide-react';

export default function UnavailableSummary({
    title,
    detail,
    icon: Icon,
}: {
    title: string;
    detail: string;
    icon: LucideIcon;
}) {
    return (
        <div className="min-w-0 bg-card p-5 sm:p-6">
            <dt className="flex items-center gap-3 text-sm font-semibold">
                <Icon
                    aria-hidden
                    className="size-4 shrink-0 text-muted-foreground"
                />
                {title}
            </dt>
            <dd className="mt-4 text-sm text-muted-foreground">
                <span className="block font-medium text-foreground">
                    Unavailable
                </span>
                <span className="mt-1 block leading-relaxed">{detail}</span>
            </dd>
        </div>
    );
}
