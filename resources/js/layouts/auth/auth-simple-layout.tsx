import { Link } from '@inertiajs/react';
import AppLogo from '@/components/app-logo';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="flex min-h-svh flex-col">
            <header className="border-b bg-panel pt-[env(safe-area-inset-top)] text-panel-foreground">
                <div className="mx-auto flex min-h-16 max-w-6xl items-center px-5 sm:px-8">
                    <Link
                        href={home()}
                        className="inline-flex min-h-11 items-center rounded-md"
                    >
                        <AppLogo />
                    </Link>
                </div>
            </header>
            <main className="mx-auto flex w-full max-w-lg flex-1 flex-col justify-center px-5 py-8 sm:px-8 sm:py-14">
                <section
                    aria-labelledby="auth-title"
                    className="rounded-lg border bg-card p-6 sm:p-8 [&_[data-slot=input]]:h-11 [&_button[data-slot=button]]:min-h-11"
                >
                    <header className="mb-7">
                        <h1
                            id="auth-title"
                            className="text-3xl font-semibold tracking-tight"
                        >
                            {title}
                        </h1>
                        {description && (
                            <p className="mt-2 text-sm leading-relaxed text-muted-foreground">
                                {description}
                            </p>
                        )}
                    </header>
                    {children}
                </section>
            </main>
        </div>
    );
}
