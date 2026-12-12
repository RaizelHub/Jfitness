import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    CalendarDays,
    DoorOpen,
    ScanLine,
    UsersRound,
    Wallet,
} from 'lucide-react';
import { index as checkIn } from '@/routes/admin/check-in';
import { index as members } from '@/routes/admin/members';
import { index as payments } from '@/routes/admin/payments';
import { calendar as training } from '@/routes/admin/training';
import { index as visits } from '@/routes/admin/visits';

const shortcuts = [
    { label: 'Scan a membership card', icon: ScanLine, href: checkIn() },
    { label: 'Review pending payments', icon: Wallet, href: payments() },
    { label: 'Open training calendar', icon: CalendarDays, href: training() },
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
    const metrics = [
        {
            title: 'Active memberships',
            value: activeMemberships,
            icon: UsersRound,
            href: members(),
        },
        {
            title: 'Pending payments',
            value: pendingPayments,
            icon: Wallet,
            href: payments(),
        },
        {
            title: 'Today’s visits',
            value: todayVisits,
            icon: DoorOpen,
            href: visits(),
        },
    ];

    return (
        <>
            <Head title="Admin dashboard" />
            <header className="flex flex-wrap items-end justify-between gap-x-8 gap-y-3 border-b pb-6">
                <h1 className="text-5xl leading-none sm:text-6xl">Dashboard</h1>
                <p className="flex items-center gap-2 text-sm text-muted-foreground">
                    <CalendarDays className="size-4 shrink-0" aria-hidden />
                    {businessDate}
                </p>
            </header>

            <section className="mt-7" aria-labelledby="gym-activity">
                <h2 id="gym-activity" className="text-xl font-bold">
                    Gym activity
                </h2>
                <dl className="mt-4 grid gap-px overflow-hidden rounded-md border bg-border sm:grid-cols-3">
                    {metrics.map(({ title, value, icon: Icon, href }) => (
                        <div key={title} className="bg-card px-4 py-4 sm:p-5">
                            <dt className="flex min-h-6 items-center gap-2 text-sm font-semibold">
                                <Icon
                                    className="size-4 shrink-0 text-muted-foreground"
                                    aria-hidden
                                />
                                <Link
                                    className="underline-offset-4 hover:underline"
                                    href={href}
                                >
                                    {title}
                                </Link>
                            </dt>
                            <dd className="mt-2 font-display text-5xl leading-none font-extrabold tabular-nums">
                                {value}
                            </dd>
                        </div>
                    ))}
                </dl>
            </section>

            <section className="mt-8" aria-labelledby="front-desk">
                <h2 id="front-desk" className="text-xl font-bold">
                    Front desk
                </h2>
                <ul className="mt-4 divide-y rounded-md border bg-card">
                    {shortcuts.map(({ label, icon: Icon, href }) => (
                        <li key={label}>
                            <Link
                                href={href}
                                className="flex min-h-12 items-center gap-3 px-4 py-2.5 text-sm font-semibold hover:bg-muted"
                            >
                                <Icon
                                    className="size-4 shrink-0 text-muted-foreground"
                                    aria-hidden
                                />
                                {label}
                                <ArrowRight
                                    className="ms-auto size-4 shrink-0"
                                    aria-hidden
                                />
                            </Link>
                        </li>
                    ))}
                </ul>
            </section>
        </>
    );
}
