import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import AppLogo from '@/components/app-logo';
import { Button } from '@/components/ui/button';
import { logout } from '@/routes';
import { home } from '@/routes/admin';

export default function AdminLayout({ children }: { children: ReactNode }) {
    return (
        <div className="min-h-svh bg-muted/30">
            <header className="border-b bg-background">
                <nav
                    aria-label="Admin account"
                    className="mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 px-6 lg:px-10"
                >
                    <Link
                        href={home()}
                        className="flex items-center gap-1.5 rounded-md"
                    >
                        <AppLogo />
                    </Link>
                    <Button asChild variant="ghost" className="h-11">
                        <Link href={logout()} as="button">
                            Sign out
                        </Link>
                    </Button>
                </nav>
            </header>
            <main className="mx-auto max-w-7xl px-6 py-12 lg:px-10">
                {children}
            </main>
        </div>
    );
}
