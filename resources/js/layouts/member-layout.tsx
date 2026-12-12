import { Link, router } from '@inertiajs/react';
import {
    CreditCard,
    Dumbbell,
    House,
    LogOut,
    QrCode,
    UserRound,
    Wallet,
} from 'lucide-react';
import type { PropsWithChildren } from 'react';
import AppLogo from '@/components/app-logo';
import { Button } from '@/components/ui/button';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';
import { logout } from '@/routes';
import { dashboard, profile } from '@/routes/member';
import { index as membership } from '@/routes/member/membership';
import { index as payments } from '@/routes/member/payments';
import { show as qrCard } from '@/routes/member/qr-card';
import { index as receipts } from '@/routes/member/receipts';
import { index as training } from '@/routes/member/training';

const items = [
    { label: 'Home', href: dashboard(), icon: House },
    { label: 'Membership', href: membership(), icon: CreditCard },
    { label: 'Training', href: training(), icon: Dumbbell },
    { label: 'QR card', href: qrCard(), icon: QrCode },
    { label: 'Payments', href: payments(), icon: Wallet },
    { label: 'Profile', href: profile(), icon: UserRound },
];

export default function MemberLayout({ children }: PropsWithChildren) {
    const { isCurrentOrParentUrl } = useCurrentUrl();

    return (
        <div className="min-h-svh pb-[calc(5.25rem+env(safe-area-inset-bottom))]">
            <header className="border-b bg-card pt-[env(safe-area-inset-top)]">
                <div className="mx-auto flex min-h-16 max-w-3xl items-center justify-between gap-3 px-5 sm:px-8">
                    <Link
                        href={dashboard()}
                        className="inline-flex min-h-11 min-w-0 items-center rounded-md"
                    >
                        <AppLogo />
                    </Link>
                    <Button variant="ghost" asChild className="h-11 shrink-0">
                        <Link
                            href={logout()}
                            as="button"
                            onClick={() => router.flushAll()}
                        >
                            <LogOut aria-hidden /> Sign out
                        </Link>
                    </Button>
                </div>
            </header>

            <main className="mx-auto max-w-3xl px-5 py-7 sm:px-8 sm:py-12">
                {children}
            </main>

            <nav
                aria-label="Member navigation"
                className="fixed inset-x-0 bottom-0 z-10 border-t bg-card pb-[env(safe-area-inset-bottom)]"
            >
                <div className="mx-auto grid max-w-md grid-cols-[.8fr_1.35fr_1fr_.8fr_1fr_.85fr] gap-0.5 px-2 py-1.5">
                    {items.map(({ label, href, icon: Icon }) => {
                        const active =
                            isCurrentOrParentUrl(href) ||
                            (label === 'Payments' &&
                                isCurrentOrParentUrl(receipts()));

                        return (
                            <Link
                                key={label}
                                href={href}
                                aria-current={active ? 'page' : undefined}
                                className={cn(
                                    'flex min-h-14 flex-col items-center justify-center gap-1 rounded-md text-[0.6875rem] font-semibold text-muted-foreground hover:bg-muted sm:text-xs',
                                    active &&
                                        'bg-accent text-accent-foreground',
                                )}
                            >
                                <Icon aria-hidden className="size-5" />
                                {label}
                            </Link>
                        );
                    })}
                </div>
            </nav>
        </div>
    );
}
