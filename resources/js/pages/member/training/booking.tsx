import { Link } from '@inertiajs/react';
import { CatalogPage, CatalogPanel } from '@/components/membership/catalog';
import {
    BalanceCard,
    SessionDetails,
    TrainingAction,
    TrainingStatus,
} from '@/components/training/ui';
import { Button } from '@/components/ui/button';
import { timeLabel } from '@/lib/membership';
import { index } from '@/routes/member/training';
import { cancel } from '@/routes/member/training/bookings';
import type { Booking } from '@/types/training';

export default function BookingDetails({
    booking,
    canCancel,
}: {
    booking: Booking;
    canCancel: boolean;
}) {
    return (
        <CatalogPage
            title={booking.session?.title ?? 'Booking details'}
            action={
                <Button asChild variant="outline">
                    <Link href={index({ query: { tab: 'bookings' } })}>
                        My bookings
                    </Link>
                </Button>
            }
        >
            <CatalogPanel>
                <div className="mb-4 flex flex-wrap items-center gap-3">
                    <TrainingStatus status={booking.status} />
                    <span className="text-sm text-muted-foreground">
                        Booking #{booking.id}
                    </span>
                </div>
                {booking.session && (
                    <SessionDetails session={booking.session} />
                )}
            </CatalogPanel>
            {booking.package && <BalanceCard balance={booking.package} />}
            {booking.attendance && (
                <CatalogPanel title="Attendance">
                    <p className="text-sm">
                        Recorded {timeLabel(booking.attendance.recorded_at)}{' '}
                        Manila time.
                    </p>
                    {booking.attendance.deduction && (
                        <p className="mt-1 text-sm">
                            One credit deducted. Balance{' '}
                            {booking.attendance.deduction.balance_before} →{' '}
                            {booking.attendance.deduction.balance_after}.
                        </p>
                    )}
                </CatalogPanel>
            )}
            {booking.status === 'reserved' && (
                <CatalogPanel title="Cancellation">
                    {canCancel ? (
                        <TrainingAction
                            action={cancel.url(booking.id)}
                            secondary
                        >
                            Cancel this reservation
                        </TrainingAction>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            Cancellation is currently unavailable for this
                            reservation.
                        </p>
                    )}
                </CatalogPanel>
            )}
        </CatalogPage>
    );
}
