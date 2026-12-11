import { usePage } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import AdminLayout from '@/layouts/admin-layout';
import MemberLayout from '@/layouts/member-layout';
import SettingsLayout from '@/layouts/settings/layout';

export default function AccountLayout({ children }: PropsWithChildren) {
    const { auth } = usePage().props;

    if (!auth.user?.email_verified_at) {
        return (
            <main className="mx-auto w-full max-w-xl px-5 py-8">
                <SettingsLayout>{children}</SettingsLayout>
            </main>
        );
    }

    const Portal = auth.user.role === 'admin' ? AdminLayout : MemberLayout;

    return (
        <Portal>
            <SettingsLayout>{children}</SettingsLayout>
        </Portal>
    );
}
