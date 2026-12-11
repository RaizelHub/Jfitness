import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import AppLogo from '@/components/app-logo';
import { Button } from '@/components/ui/button';
import { logout } from '@/routes';
import { home } from '@/routes/member';

export default function MemberLayout({ children }: { children: ReactNode }) {
    return (
        <div className="min-h-svh bg-background">
            <header className="border-b">
                <nav
                    aria-label="Member account"
                    className="mx-auto flex h-16 max-w-xl items-center justify-between gap-3 px-5"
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
            <main className="mx-auto max-w-xl px-5 py-10 sm:py-14">
                {children}
            </main>
        </div>
    );
}
