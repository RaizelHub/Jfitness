import { Head, Link, usePage } from '@inertiajs/react';
import { CalendarDays, CreditCard } from 'lucide-react';
import MemberVisitList from '@/components/entry/member-visit-list';
import { CatalogPanel } from '@/components/membership/catalog';
import UnavailableSummary from '@/components/unavailable-summary';
import { Button } from '@/components/ui/button';
import { membershipLabels } from '@/lib/membership';
import { index as membership } from '@/routes/member/membership';
import { show as qrCard } from '@/routes/member/qr-card';
import { index as visits } from '@/routes/member/visits';
import type { Auth } from '@/types';
import type { Visit } from '@/types/entry';
import type { MembershipStatus } from '@/types/membership';

export default function MemberHome({
    memberNumber,
    membershipStatus,
    visitCount,
    recentVisits,
}: {
    memberNumber: string;
    membershipStatus: MembershipStatus;
    visitCount: number;
    recentVisits: Visit[];
}) {
    const { auth } = usePage<{ auth: Auth }>().props;

    return (
        <>
            <Head title="Member home" />
            <h1 className="text-3xl font-semibold tracking-tight break-words sm:text-4xl">
                Welcome, {auth.user.name}
            </h1>

            <section
                aria-labelledby="membership"
                className="mt-6 rounded-lg border border-panel-border bg-panel p-5 text-panel-foreground sm:p-7"
            >
                <div className="flex items-start justify-between gap-4">
                    <h2
                        id="membership"
                        className="text-xl font-semibold tracking-tight"
                    >
                        Your membership
                    </h2>
                    <CreditCard
                        aria-hidden
                        className="size-5 shrink-0 text-brand"
                    />
                </div>
                <p className="mt-3 font-semibold text-panel-foreground">
                    {membershipLabels[membershipStatus]}
                </p>
                <p className="mt-1 text-sm text-panel-muted">{memberNumber}</p>
                <div className="mt-4 flex flex-wrap gap-2">
                    <Button
                        className="h-11 bg-brand text-brand-foreground hover:bg-brand/90"
                        asChild
                    >
                        <Link href={qrCard()}>Show membership QR</Link>
                    </Button>
                    <Button
                        className="h-11 border-panel-border bg-transparent text-panel-foreground hover:bg-panel-border hover:text-panel-foreground"
                        variant="outline"
                        asChild
                    >
                        <Link href={membership()}>Manage membership</Link>
                    </Button>
                </div>
            </section>

            <section aria-labelledby="member-activity" className="mt-8">
                <h2
                    id="member-activity"
                    className="text-xl font-semibold tracking-tight"
                >
                    Activity
                </h2>
                <CatalogPanel className="mt-3" title="Recent visits">
                    <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <p className="text-sm text-muted-foreground">
                            {visitCount}{' '}
                            {visitCount === 1
                                ? 'recorded visit'
                                : 'recorded visits'}
                        </p>
                        <Button asChild variant="outline">
                            <Link href={visits()}>View history</Link>
                        </Button>
                    </div>
                    <MemberVisitList visits={recentVisits} />
                </CatalogPanel>
                <dl className="mt-4 overflow-hidden rounded-lg border bg-border">
                    <UnavailableSummary
                        title="Upcoming bookings"
                        detail="Booking and session balances are coming in a later phase."
                        icon={CalendarDays}
                    />
                </dl>
            </section>
        </>
    );
}
