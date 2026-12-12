import { usePage } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { dashboard, profile } from '@/routes/admin';

export default function AdminLayout({ children }: PropsWithChildren) {
    const { component } = usePage();
    const breadcrumbs = [{ title: 'Dashboard', href: dashboard() }];

    if (component.startsWith('settings/')) {
        breadcrumbs.push({ title: 'Account', href: profile() });
    }

    return (
        <AppShell>
            <AppSidebar />
            <AppContent data-admin="" className="min-w-0">
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                <div className="mx-auto w-full max-w-7xl px-5 py-8 sm:px-8 lg:px-10 lg:py-12">
                    {children}
                </div>
            </AppContent>
        </AppShell>
    );
}
