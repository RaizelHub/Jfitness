import { Link } from '@inertiajs/react';
import { CalendarDays, MapPin } from 'lucide-react';
import {
    CatalogBadge,
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
    Pager,
} from '@/components/membership/catalog';
import {
    BalanceCard,
    TrainingAction,
    TrainingLinks,
    TrainingStatus,
    weekdays,
} from '@/components/training/ui';
import { Button } from '@/components/ui/button';
import { pesos, timeLabel } from '@/lib/membership';
import { index } from '@/routes/member/training';
import { show as bookingDetails } from '@/routes/member/training/bookings';
import { photo } from '@/routes/member/training/coaches';
import { purchase } from '@/routes/member/training/packages';
import { show as sessionDetails } from '@/routes/member/training/sessions';
import type { PageResults } from '@/types/membership';
import type {
    Balance,
    Booking,
    Coach,
    TrainingPackage,
    TrainingSession,
} from '@/types/training';

const labels = {
    classes: 'Classes',
    personal: 'Personal training',
    coaches: 'Coaches',
    packages: 'Packages',
    bookings: 'Bookings',
    history: 'Attendance history',
};

export default function Training({
    tab,
    sessions,
    coaches,
    packages,
    bookings,
    balances,
    canBuy,
}: {
    tab: keyof typeof labels;
    sessions?: PageResults<TrainingSession>;
    coaches?: PageResults<Coach>;
    packages?: PageResults<TrainingPackage>;
    bookings?: PageResults<Booking>;
    balances?: PageResults<Balance>;
    canBuy?: boolean;
}) {
    return (
        <CatalogPage title="Training">
            <TrainingLinks
                label="Training pages"
                links={Object.entries(labels).map(([key, label]) => ({
                    href: index.url({ query: { tab: key } }),
                    label,
                    active: key === tab,
                }))}
            />

            {sessions && (
                <div className="space-y-3">
                    <h2 className="text-xl font-semibold">{labels[tab]}</h2>
                    {!sessions.data.length && (
                        <EmptyCatalog>
                            No upcoming sessions are open for booking.
                        </EmptyCatalog>
                    )}
                    {sessions.data.map((session) => {
                        const remaining = Math.max(
                            0,
                            session.capacity - (session.occupied ?? 0),
                        );
                        return (
                            <CatalogPanel key={session.id}>
                                <div className="flex flex-wrap items-start justify-between gap-2">
                                    <h3 className="text-lg font-semibold">
                                        {session.title}
                                    </h3>
                                    <CatalogBadge positive={remaining > 0}>
                                        {remaining === 0
                                            ? 'Full'
                                            : remaining +
                                              (remaining === 1
                                                  ? ' slot left'
                                                  : ' slots left')}
                                    </CatalogBadge>
                                </div>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {session.coach.name} ·{' '}
                                    {session.service.name}
                                </p>
                                <div className="mt-3 flex flex-col gap-2 text-sm">
                                    <span className="flex items-center gap-2">
                                        <CalendarDays
                                            className="size-4 shrink-0"
                                            aria-hidden
                                        />
                                        {timeLabel(session.starts_at)} Manila
                                        time
                                    </span>
                                    <span className="flex items-center gap-2">
                                        <MapPin
                                            className="size-4 shrink-0"
                                            aria-hidden
                                        />
                                        {session.venue}
                                    </span>
                                </div>
                                <Button
                                    asChild
                                    variant="outline"
                                    className="mt-4 min-h-11"
                                >
                                    <Link href={sessionDetails(session.id)}>
                                        Session details
                                    </Link>
                                </Button>
                            </CatalogPanel>
                        );
                    })}
                    <Pager page={sessions} />
                </div>
            )}

            {coaches && (
                <div className="grid gap-4 sm:grid-cols-2">
                    {!coaches.data.length && (
                        <EmptyCatalog>
                            No active coach profiles are available.
                        </EmptyCatalog>
                    )}
                    {coaches.data.map((coach) => (
                        <CatalogPanel key={coach.id}>
                            <div className="flex items-center gap-3">
                                {coach.has_photo && (
                                    <img
                                        src={photo.url(coach.id)}
                                        alt=""
                                        width={64}
                                        height={64}
                                        loading="lazy"
                                        className="size-16 rounded-lg object-cover"
                                    />
                                )}
                                <h2 className="text-lg font-semibold">
                                    {coach.name}
                                </h2>
                            </div>
                            {coach.biography && (
                                <p className="mt-3 text-sm leading-relaxed whitespace-pre-line">
                                    {coach.biography}
                                </p>
                            )}
                            <dl className="mt-4 space-y-3 text-sm">
                                {coach.specializations && (
                                    <div>
                                        <dt className="font-medium">
                                            Specializations
                                        </dt>
                                        <dd className="whitespace-pre-line">
                                            {coach.specializations}
                                        </dd>
                                    </div>
                                )}
                                {coach.qualifications && (
                                    <div>
                                        <dt className="font-medium">
                                            Qualifications
                                        </dt>
                                        <dd className="whitespace-pre-line">
                                            {coach.qualifications}
                                        </dd>
                                    </div>
                                )}
                                {!!coach.services.length && (
                                    <div>
                                        <dt className="font-medium">
                                            Services
                                        </dt>
                                        <dd>
                                            {coach.services
                                                .map((service) => service.name)
                                                .join(', ')}
                                        </dd>
                                    </div>
                                )}
                                {!!coach.availability.length && (
                                    <div>
                                        <dt className="font-medium">
                                            Manila availability
                                        </dt>
                                        <dd>
                                            <ul className="mt-1 space-y-1">
                                                {coach.availability.map(
                                                    (window, i) => (
                                                        <li key={i}>
                                                            {
                                                                weekdays[
                                                                    window.day -
                                                                        1
                                                                ]
                                                            }{' '}
                                                            {window.opens}–
                                                            {window.closes}
                                                        </li>
                                                    ),
                                                )}
                                            </ul>
                                        </dd>
                                    </div>
                                )}
                            </dl>
                        </CatalogPanel>
                    ))}
                    <Pager page={coaches} />
                </div>
            )}

            {packages && (
                <div className="space-y-3">
                    {packages.data.length > 0 && !canBuy && (
                        <p
                            role="status"
                            className="rounded-lg border bg-card p-4 text-sm"
                        >
                            Training package purchases are currently
                            unavailable.
                        </p>
                    )}
                    {!packages.data.length && (
                        <EmptyCatalog>
                            No training packages are currently offered.
                        </EmptyCatalog>
                    )}
                    {packages.data.map((item) => (
                        <CatalogPanel key={item.id}>
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <h2 className="text-lg font-semibold">
                                    {item.offering.name}
                                </h2>
                                <strong>
                                    {pesos(item.offering.base_price_cents)}
                                </strong>
                            </div>
                            <p className="mt-2 text-sm">
                                {item.credits}{' '}
                                {item.credits === 1 ? 'session' : 'sessions'} ·
                                Valid for {item.offering.duration}{' '}
                                {item.offering.duration === 1
                                    ? item.offering.duration_unit.slice(0, -1)
                                    : item.offering.duration_unit}
                            </p>
                            <p className="mt-2 text-sm text-muted-foreground">
                                {item.services
                                    .map((service) => service.name)
                                    .join(', ')}
                            </p>
                            {item.offering.benefits && (
                                <p className="mt-3 text-sm whitespace-pre-line">
                                    {item.offering.benefits}
                                </p>
                            )}
                            {canBuy && (
                                <div className="mt-4">
                                    <TrainingAction
                                        action={purchase.url(item.id)}
                                        values={{
                                            expected_price_cents:
                                                item.offering.base_price_cents,
                                        }}
                                    >
                                        Request package
                                    </TrainingAction>
                                </div>
                            )}
                        </CatalogPanel>
                    ))}
                    <Pager page={packages} />
                </div>
            )}

            {bookings && (
                <div className="space-y-3">
                    <h2 className="text-xl font-semibold">
                        {tab === 'history'
                            ? 'Previous bookings'
                            : 'Upcoming bookings'}
                    </h2>
                    {!bookings.data.length && (
                        <EmptyCatalog>
                            {tab === 'history'
                                ? 'Your previous bookings will appear here.'
                                : 'You have no upcoming bookings.'}
                        </EmptyCatalog>
                    )}
                    {bookings.data.map((booking) => (
                        <CatalogPanel key={booking.id}>
                            <div className="flex flex-wrap items-start justify-between gap-2">
                                <h3 className="text-base font-semibold">
                                    {booking.session?.title}
                                </h3>
                                <TrainingStatus status={booking.status} />
                            </div>
                            {booking.session && (
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {timeLabel(booking.session.starts_at)}{' '}
                                    Manila time
                                </p>
                            )}
                            <Button
                                asChild
                                variant="outline"
                                className="mt-3 min-h-11"
                            >
                                <Link href={bookingDetails(booking.id)}>
                                    Booking details
                                </Link>
                            </Button>
                        </CatalogPanel>
                    ))}
                    <Pager page={bookings} />
                </div>
            )}

            {balances && (
                <div className="space-y-3">
                    <h2 className="text-xl font-semibold">
                        Prepaid session balances
                    </h2>
                    {!balances.data.length && (
                        <EmptyCatalog>
                            Confirmed training packages will appear here.
                        </EmptyCatalog>
                    )}
                    {balances.data.map((balance) => (
                        <BalanceCard key={balance.id} balance={balance} />
                    ))}
                    <Pager page={balances} />
                </div>
            )}
        </CatalogPage>
    );
}
