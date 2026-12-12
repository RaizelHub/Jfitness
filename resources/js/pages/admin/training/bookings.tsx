import { Form, Link } from '@inertiajs/react';
import {
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
    FieldSelect,
    Pager,
} from '@/components/membership/catalog';
import AdminTrainingNav from '@/components/training/admin-nav';
import { TrainingStatus } from '@/components/training/ui';
import { Button } from '@/components/ui/button';
import { timeLabel } from '@/lib/membership';
import { index } from '@/routes/admin/training/bookings';
import { show } from '@/routes/admin/training/sessions';
import type { PageResults } from '@/types/membership';
import type { Booking } from '@/types/training';

export default function BookingDirectory({
    bookings,
    status,
}: {
    bookings: PageResults<Booking>;
    status: string;
}) {
    return (
        <CatalogPage title="Booking directory">
            <AdminTrainingNav current="bookings" />
            <Form
                action={index.url()}
                method="get"
                className="flex items-end gap-3"
            >
                <FieldSelect
                    id="status"
                    label="Booking status"
                    name="status"
                    defaultValue={status}
                >
                    <option value="">All statuses</option>
                    <option value="reserved">Reserved</option>
                    <option value="attended">Attended</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="missed">Missed</option>
                </FieldSelect>
                <Button variant="outline" className="min-h-11">
                    Filter
                </Button>
            </Form>
            {!bookings.data.length && (
                <EmptyCatalog>
                    No bookings match the selected status.
                </EmptyCatalog>
            )}
            {bookings.data.length > 0 && (
                <CatalogPanel>
                    <ul className="divide-y">
                        {bookings.data.map((booking) => (
                            <li
                                key={booking.id}
                                className="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                            >
                                <div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <strong>
                                            {booking.member?.user.name}
                                        </strong>
                                        <TrainingStatus
                                            status={booking.status}
                                        />
                                    </div>
                                    {booking.session && (
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            {booking.session.title} ·{' '}
                                            {timeLabel(
                                                booking.session.starts_at,
                                            )}{' '}
                                            Manila time
                                        </p>
                                    )}
                                </div>
                                {booking.session && (
                                    <Button variant="outline" asChild>
                                        <Link href={show(booking.session.id)}>
                                            Attendance workspace
                                        </Link>
                                    </Button>
                                )}
                            </li>
                        ))}
                    </ul>
                </CatalogPanel>
            )}
            <Pager page={bookings} />
        </CatalogPage>
    );
}
