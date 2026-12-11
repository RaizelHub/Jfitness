import { Head, Link, usePage } from '@inertiajs/react';
import { CalendarDays, CreditCard, Footprints } from 'lucide-react';
import UnavailableSummary from '@/components/unavailable-summary';
import { Button } from '@/components/ui/button';
import { membershipLabels } from '@/lib/membership';
import { index as membership } from '@/routes/member/membership';
import type { Auth } from '@/types';
import type { MembershipStatus } from '@/types/membership';

export default function MemberHome({
    memberNumber,
    membershipStatus,
}: {
    memberNumber: string;
    membershipStatus: MembershipStatus;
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
                <Button
                    className="mt-4 h-11 bg-brand text-brand-foreground hover:bg-brand/90"
                    asChild
                >
                    <Link href={membership()}>Manage membership</Link>
                </Button>
            </section>

            <section aria-labelledby="member-activity" className="mt-8">
                <h2
                    id="member-activity"
                    className="text-xl font-semibold tracking-tight"
                >
                    Activity
                </h2>
                <dl className="mt-3 grid gap-px overflow-hidden rounded-lg border bg-border sm:grid-cols-2">
                    <UnavailableSummary
                        title="Upcoming bookings"
                        detail="Booking and session balances are coming in a later phase."
                        icon={CalendarDays}
                    />
                    <UnavailableSummary
                        title="Recent visits"
                        detail="Visits will show here once check-in is available."
                        icon={Footprints}
                    />
                </dl>
            </section>
        </>
    );
}
