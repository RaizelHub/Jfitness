import { Form, Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import {
    CatalogBadge,
    CatalogPage,
    CatalogPanel,
    FieldInput,
} from '@/components/membership/catalog';
import AdminTrainingNav from '@/components/training/admin-nav';
import { localTime, trainingDate, weekdays } from '@/components/training/ui';
import { Button } from '@/components/ui/button';
import { dateLabel } from '@/lib/membership';
import { calendar } from '@/routes/admin/training';
import { create, show } from '@/routes/admin/training/sessions';
import type { TrainingSession } from '@/types/training';

export default function Calendar({
    week,
    previous,
    next,
    sessions,
}: {
    week: string;
    previous: string;
    next: string;
    sessions: TrainingSession[];
}) {
    const days = weekdays.map((label, day) => ({
        label,
        date: new Date(Date.parse(week + 'T00:00:00Z') + day * 86400000)
            .toISOString()
            .slice(0, 10),
    }));

    return (
        <CatalogPage
            title="Session calendar"
            description="Group classes and personal training in Manila time."
            action={
                <Button asChild>
                    <Link href={create()}>Schedule a session</Link>
                </Button>
            }
        >
            <AdminTrainingNav current="calendar" />
            <div className="flex flex-wrap items-end justify-between gap-4">
                <div className="flex flex-wrap items-center gap-2">
                    <Button asChild variant="outline">
                        <Link
                            href={calendar({ query: { date: previous } })}
                            aria-label="Previous week"
                        >
                            <ChevronLeft aria-hidden />
                        </Link>
                    </Button>
                    <p className="px-2 text-sm font-semibold">
                        {dateLabel(week)} – {dateLabel(days[6].date)}
                    </p>
                    <Button asChild variant="outline">
                        <Link
                            href={calendar({ query: { date: next } })}
                            aria-label="Next week"
                        >
                            <ChevronRight aria-hidden />
                        </Link>
                    </Button>
                </div>
                <Form
                    action={calendar.url()}
                    method="get"
                    className="flex items-end gap-2"
                >
                    {({ errors, processing }) => (
                        <>
                            <FieldInput
                                id="calendar-date"
                                name="date"
                                label="Go to date"
                                type="date"
                                defaultValue={week}
                                required
                                error={errors.date}
                            />
                            <Button
                                className="min-h-11"
                                variant="outline"
                                disabled={processing}
                            >
                                Go
                            </Button>
                        </>
                    )}
                </Form>
            </div>
            <CatalogPanel className="divide-y p-0 sm:p-0">
                {days.map(({ label, date }) => {
                    const rows = sessions.filter(
                        (session) => trainingDate(session.starts_at) === date,
                    );
                    return (
                        <section
                            key={date}
                            className="grid items-start gap-3 p-4 sm:grid-cols-[9rem_minmax(0,1fr)]"
                        >
                            <div>
                                <h2 className="font-semibold">{label}</h2>
                                <p className="text-sm text-muted-foreground">
                                    {dateLabel(date)}
                                </p>
                            </div>
                            <div className="space-y-2">
                                {!rows.length && (
                                    <p className="text-sm text-muted-foreground">
                                        No sessions scheduled
                                    </p>
                                )}
                                {rows.map((session) => (
                                    <Link
                                        key={session.id}
                                        href={show(session.id)}
                                        className="block rounded-md border p-3 hover:bg-muted focus-visible:outline-2 focus-visible:outline-ring"
                                    >
                                        <div className="flex flex-wrap items-start justify-between gap-2">
                                            <strong>{session.title}</strong>
                                            <CatalogBadge
                                                positive={
                                                    session.open &&
                                                    !session.cancelled_at
                                                }
                                            >
                                                {session.cancelled_at
                                                    ? 'Cancelled'
                                                    : session.open
                                                      ? 'Open'
                                                      : 'Closed'}
                                            </CatalogBadge>
                                        </div>
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            {localTime(session.starts_at)} ·{' '}
                                            {session.service.name} ·{' '}
                                            {session.coach.name} ·{' '}
                                            {session.occupied ?? 0}/
                                            {session.capacity} booked
                                        </p>
                                    </Link>
                                ))}
                            </div>
                        </section>
                    );
                })}
            </CatalogPanel>
        </CatalogPage>
    );
}
