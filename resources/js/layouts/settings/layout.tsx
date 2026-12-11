import { Link, usePage } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import { Button } from '@/components/ui/button';
import { profile as adminProfile } from '@/routes/admin';
import { edit as editAppearance } from '@/routes/appearance';
import { profile as memberProfile } from '@/routes/member';
import { edit as editSecurity } from '@/routes/security';
import { notice } from '@/routes/verification';

export default function SettingsLayout({ children }: PropsWithChildren) {
    const {
        component,
        props: { auth },
    } = usePage();
    const items = [
        {
            key: 'settings/profile',
            label: 'Profile',
            href:
                auth.user?.role === 'admin' ? adminProfile() : memberProfile(),
        },
        { key: 'settings/security', label: 'Security', href: editSecurity() },
        {
            key: 'settings/appearance',
            label: 'Appearance',
            href: editAppearance(),
        },
    ];
    const current = items.find((item) => item.key === component);

    return (
        <>
            <header className="mb-6">
                <h1 className="text-3xl font-semibold tracking-tight sm:text-4xl">
                    {current?.label ?? 'Account settings'}
                </h1>
                {auth.user?.email_verified_at ? (
                    <nav
                        aria-label="Account settings"
                        className="mt-4 flex flex-wrap gap-1 border-b pb-2"
                    >
                        {items.map((item) => (
                            <Button
                                asChild
                                key={item.key}
                                className="min-h-11"
                                variant={
                                    item === current ? 'secondary' : 'ghost'
                                }
                            >
                                <Link
                                    href={item.href}
                                    aria-current={
                                        item === current ? 'page' : undefined
                                    }
                                >
                                    {item.label}
                                </Link>
                            </Button>
                        ))}
                    </nav>
                ) : (
                    <Button
                        asChild
                        variant="link"
                        className="mt-2 min-h-11 px-0"
                    >
                        <Link href={notice()}>Back to verification</Link>
                    </Button>
                )}
            </header>
            <section className="max-w-2xl space-y-9 rounded-lg border bg-card p-5 sm:p-7">
                {children}
            </section>
        </>
    );
}
