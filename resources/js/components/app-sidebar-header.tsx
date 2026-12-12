import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { Skeleton } from '@/components/ui/skeleton';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        const start = router.on('start', ({ detail }) => {
            if (detail.visit.method === 'get' && detail.visit.showProgress) {
                setLoading(true);
            }
        });
        const stop = router.on('finish', () => setLoading(false));

        return () => {
            start();
            stop();
        };
    }, []);

    return (
        <header className="relative flex min-h-14 shrink-0 items-center gap-3 border-b bg-card px-5 sm:px-8">
            <SidebarTrigger
                aria-label="Toggle admin navigation"
                className="-ml-2 size-10"
            />
            <Breadcrumbs breadcrumbs={breadcrumbs} />
            {loading && (
                <div
                    role="status"
                    className="ml-auto hidden items-center gap-2 sm:flex"
                >
                    <Skeleton className="h-2 w-16 bg-brand/40" />
                    <span className="sr-only">Loading page</span>
                </div>
            )}
        </header>
    );
}
