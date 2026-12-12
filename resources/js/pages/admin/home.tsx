import { Head, Link } from '@inertiajs/react';
import {
    CalendarClock,
    CalendarDays,
    DoorOpen,
    ReceiptText,
    UsersRound,
    Wallet,
} from 'lucide-react';
import UnavailableSummary from '@/components/unavailable-summary';
import { index as checkIn } from '@/routes/admin/check-in';
import { index as payments } from '@/routes/admin/payments';

const summaries = [
    {
        title: 'Expiring memberships',
        detail: 'Requires membership validity dates.',
        icon: CalendarClock,
    },
    {
        title: "Today's sales",
        detail: 'Daily reconciliation is planned for Phase 07.',
        icon: ReceiptText,
    },
    {
        title: 'Upcoming sessions',
        detail: 'Requires published training schedules.',
        icon: CalendarDays,
    },
];

export default function AdminHome({
    businessDate,
    activeMemberships,
    pendingPayments,
    todayVisits,
}: {
    businessDate: string;
    activeMemberships: number;
    pendingPayments: number;
    todayVisits: number;
}) {
    return (
        <>
            <Head title="Admin dashboard" />
            <header className="flex flex-wrap items-end justify-between gap-x-8 gap-y-3 border-b pb-7">
                <h1 className="text-4xl font-semibold tracking-tight sm:text-5xl">
                    Dashboard
                </h1>
                <p className="flex items-center gap-2 text-sm text-muted-foreground">
                    <CalendarDays className="size-4" aria-hidden />
                    {businessDate}
                </p>
            </header>

            <section className="mt-8" aria-labelledby="gym-activity">
                <h2
                    id="gym-activity"
                    className="text-xl font-semibold tracking-tight"
                >
                    Gym activity
                </h2>
                <dl className="mt-4 grid gap-px overflow-hidden rounded-lg border bg-border sm:grid-cols-2 xl:grid-cols-3">
                    <div className="bg-card p-5 sm:p-6">
                        <dt className="flex items-center gap-3 text-sm font-semibold">
                            <UsersRound
                                aria-hidden
                                className="size-4 text-muted-foreground"
                            />{' '}
                            Active memberships
                        </dt>
                        <dd className="mt-4 text-2xl font-semibold tabular-nums">
                            {activeMemberships}
                        </dd>
                    </div>
                    <div className="bg-card p-5 sm:p-6">
                        <dt className="flex items-center gap-3 text-sm font-semibold">
                            <Wallet
                                aria-hidden
                                className="size-4 text-muted-foreground"
                            />
                            <Link
                                href={payments()}
                                className="underline-offset-4 hover:underline"
                            >
                                Pending payments
                            </Link>
                        </dt>
                        <dd className="mt-4 text-2xl font-semibold tabular-nums">
                            {pendingPayments}
                        </dd>
                    </div>
                    <div className="bg-card p-5 sm:p-6">
                        <dt className="flex items-center gap-3 text-sm font-semibold">
                            <DoorOpen
                                aria-hidden
                                className="size-4 text-muted-foreground"
                            />
                            <Link
                                href={checkIn()}
                                className="underline-offset-4 hover:underline"
                            >
                                Today’s visits
                            </Link>
                        </dt>
                        <dd className="mt-4 text-2xl font-semibold tabular-nums">
                            {todayVisits}
                        </dd>
                    </div>
                    {summaries.map((summary) => (
                        <UnavailableSummary key={summary.title} {...summary} />
                    ))}
                </dl>
            </section>
        </>
    );
}
