import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { Button } from '@/components/ui/button';
import { dashboard, login, register } from '@/routes';

export default function Welcome() {
    const { auth } = usePage().props;

    return (
        <div className="flex min-h-svh flex-col bg-background">
            <Head title="Member portal" />
            <header className="border-b">
                <div className="mx-auto flex h-18 max-w-6xl items-center px-6 sm:px-10">
                    <AppLogo />
                </div>
            </header>

            <main className="mx-auto flex w-full max-w-6xl flex-1 items-center px-6 py-20 sm:px-10 sm:py-28">
                <div className="max-w-2xl">
                    <h1 className="text-5xl leading-[0.98] font-semibold tracking-tight sm:text-7xl">
                        Your JFitness account
                    </h1>
                    <p className="mt-6 max-w-md leading-relaxed text-muted-foreground sm:text-lg">
                        Manage your account at JFitness Gym in Malaybalay City.
                    </p>
                    <div className="mt-8 flex flex-wrap gap-3">
                        {auth.user ? (
                            <Button asChild size="lg" className="h-11">
                                <Link href={dashboard()}>
                                    {auth.user.role === 'admin'
                                        ? 'Open admin dashboard'
                                        : 'Open member portal'}{' '}
                                    <ArrowRight aria-hidden />
                                </Link>
                            </Button>
                        ) : (
                            <>
                                <Button asChild size="lg" className="h-11">
                                    <Link href={login()}>
                                        Sign in <ArrowRight aria-hidden />
                                    </Link>
                                </Button>
                                <Button
                                    asChild
                                    size="lg"
                                    variant="outline"
                                    className="h-11"
                                >
                                    <Link href={register()}>
                                        Create an account
                                    </Link>
                                </Button>
                            </>
                        )}
                    </div>
                </div>
            </main>
        </div>
    );
}
