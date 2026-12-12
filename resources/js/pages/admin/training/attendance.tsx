import { Link } from '@inertiajs/react';
import {
    CatalogBadge,
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
    Pager,
} from '@/components/membership/catalog';
import {
    SessionDetails,
    TrainingAction,
    TrainingStatus,
} from '@/components/training/ui';
import { Button } from '@/components/ui/button';
import { timeLabel } from '@/lib/membership';
import { calendar } from '@/routes/admin/training';
import { attendance, cancel } from '@/routes/admin/training/bookings';
import { availability, edit } from '@/routes/admin/training/sessions';
import type { PageResults } from '@/types/membership';
import type { Booking, TrainingSession } from '@/types/training';

export default function Attendance({
    session,
    bookings,
    editable,
    canChangeAvailability,
    canCancelBooking,
    canAttend,
    canMiss,
}: {
    session: TrainingSession;
    bookings: PageResults<Booking>;
    editable: boolean;
    canChangeAvailability: boolean;
    canCancelBooking: boolean;
    canAttend: boolean;
    canMiss: boolean;
}) {
    return (
        <CatalogPage
            title={session.title}
            action={
                <Button variant="outline" asChild>
                    <Link href={calendar()}>Session calendar</Link>
                </Button>
            }
        >
            <CatalogPanel>
                <div className="mb-4">
                    <CatalogBadge
                        positive={session.open && !session.cancelled_at}
                    >
                        {session.cancelled_at
                            ? 'Cancelled'
                            : session.open
                              ? 'Open'
                              : 'Closed'}
                    </CatalogBadge>
                </div>
                <SessionDetails session={session} />
                {canChangeAvailability && (
                    <div className="mt-5 flex flex-wrap gap-2">
                        <TrainingAction
                            action={availability.url(session.id)}
                            method="patch"
                            values={{ action: session.open ? 'close' : 'open' }}
                            secondary
                        >
                            {session.open
                                ? 'Close reservations'
                                : 'Open reservations'}
                        </TrainingAction>
                        {editable && (
                            <>
                                <Button
                                    asChild
                                    variant="outline"
                                    className="min-h-11"
                                >
                                    <Link href={edit(session.id)}>
                                        Edit schedule
                                    </Link>
                                </Button>
                                <TrainingAction
                                    action={availability.url(session.id)}
                                    method="patch"
                                    values={{ action: 'cancel' }}
                                    secondary
                                >
                                    Cancel empty session
                                </TrainingAction>
                            </>
                        )}
                    </div>
                )}
            </CatalogPanel>
            <CatalogPanel title="Attendance workspace">
                {!bookings.data.length && (
                    <EmptyCatalog>
                        No reservations have been made for this session.
                    </EmptyCatalog>
                )}
                <ul className="divide-y">
                    {bookings.data.map((booking) => (
                        <li
                            key={booking.id}
                            className="grid gap-3 py-4 first:pt-0 lg:grid-cols-[minmax(0,1fr)_auto]"
                        >
                            <div>
                                <div className="flex flex-wrap gap-2">
                                    <h3 className="font-semibold">
                                        {booking.member?.user.name}
                                    </h3>
                                    <TrainingStatus status={booking.status} />
                                </div>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {booking.member?.number} · Booking #
                                    {booking.id}
                                </p>
                                {booking.attendance && (
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        Recorded{' '}
                                        {timeLabel(
                                            booking.attendance.recorded_at,
                                        )}
                                        {booking.attendance.deduction &&
                                            ' · 1 credit deducted'}
                                    </p>
                                )}
                            </div>
                            {booking.status === 'reserved' && (
                                <div className="flex flex-wrap gap-2">
                                    {canAttend && (
                                        <TrainingAction
                                            action={attendance.url(booking.id)}
                                            values={{ outcome: 'attended' }}
                                        >
                                            Confirm attendance
                                        </TrainingAction>
                                    )}
                                    {canMiss && (
                                        <TrainingAction
                                            action={attendance.url(booking.id)}
                                            values={{ outcome: 'missed' }}
                                            secondary
                                        >
                                            Mark missed
                                        </TrainingAction>
                                    )}
                                    {canCancelBooking && (
                                        <TrainingAction
                                            action={cancel.url(booking.id)}
                                            secondary
                                        >
                                            Cancel booking
                                        </TrainingAction>
                                    )}
                                </div>
                            )}
                        </li>
                    ))}
                </ul>
                <Pager page={bookings} />
            </CatalogPanel>
        </CatalogPage>
    );
}
