import { Link } from '@inertiajs/react';
import {
    CatalogBadge,
    CatalogPage,
    CatalogPanel,
} from '@/components/membership/catalog';
import { SessionDetails, TrainingAction } from '@/components/training/ui';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/member/training';
import { show } from '@/routes/member/training/bookings';
import { reserve } from '@/routes/member/training/sessions';
import type { TrainingSession } from '@/types/training';

export default function Session({
    session,
    canReserve,
    bookingId,
}: {
    session: TrainingSession;
    canReserve: boolean;
    bookingId: number | null;
}) {
    const remaining = Math.max(0, session.capacity - (session.occupied ?? 0));
    return (
        <CatalogPage
            title={session.title}
            action={
                <Button variant="outline" asChild>
                    <Link
                        href={index({
                            query: {
                                tab:
                                    session.service.kind === 'personal'
                                        ? 'personal'
                                        : 'classes',
                            },
                        })}
                    >
                        Browse sessions
                    </Link>
                </Button>
            }
        >
            <CatalogPanel>
                <div className="mb-4">
                    <CatalogBadge positive={remaining > 0}>
                        {remaining === 0
                            ? 'Full'
                            : remaining +
                              (remaining === 1 ? ' slot left' : ' slots left')}
                    </CatalogBadge>
                </div>
                <SessionDetails session={session} />
            </CatalogPanel>
            <CatalogPanel title="Reservation">
                {bookingId ? (
                    <Button asChild>
                        <Link href={show(bookingId)}>View your booking</Link>
                    </Button>
                ) : canReserve ? (
                    <div className="space-y-4">
                        <p className="text-sm">
                            Reserve with one eligible prepaid session. Your
                            balance is deducted when staff confirm attendance.
                        </p>
                        <div className="flex flex-wrap gap-2">
                            <TrainingAction action={reserve.url(session.id)}>
                                Reserve a slot
                            </TrainingAction>
                            <Button
                                asChild
                                variant="outline"
                                className="min-h-11"
                            >
                                <Link
                                    href={index({ query: { tab: 'packages' } })}
                                >
                                    View packages
                                </Link>
                            </Button>
                        </div>
                    </div>
                ) : (
                    <p className="text-sm text-muted-foreground">
                        Reservations are currently unavailable for this session.
                    </p>
                )}
            </CatalogPanel>
        </CatalogPage>
    );
}
