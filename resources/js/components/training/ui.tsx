import { Form, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { CatalogBadge, CatalogPanel } from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import { pesos, timeLabel } from '@/lib/membership';
import { cn } from '@/lib/utils';
import type { Balance, BookingStatus, TrainingSession } from '@/types/training';

export const weekdays = [
    'Monday',
    'Tuesday',
    'Wednesday',
    'Thursday',
    'Friday',
    'Saturday',
    'Sunday',
];

export function trainingDate(at: string) {
    return new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Manila',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).format(new Date(at));
}

export function localTime(at: string) {
    return new Intl.DateTimeFormat('en-PH', {
        timeZone: 'Asia/Manila',
        hour: 'numeric',
        minute: '2-digit',
    }).format(new Date(at));
}

export function TrainingLinks({
    links,
    label,
}: {
    links: { label: string; href: string; active?: boolean }[];
    label: string;
}) {
    return (
        <nav aria-label={label} className="flex flex-wrap gap-2">
            {links.map((link) => (
                <Button
                    key={link.label}
                    variant={link.active ? 'default' : 'outline'}
                    asChild
                    className="min-h-11"
                >
                    <Link
                        href={link.href}
                        aria-current={link.active ? 'page' : undefined}
                    >
                        {link.label}
                    </Link>
                </Button>
            ))}
        </nav>
    );
}

export function TrainingAction({
    action,
    method = 'post',
    values,
    children,
    secondary = false,
}: {
    action: string;
    method?: 'post' | 'patch';
    values?: Record<string, string | number>;
    children: ReactNode;
    secondary?: boolean;
}) {
    return (
        <Form
            action={action}
            method={method}
            options={{ preserveScroll: true }}
            className="space-y-2"
        >
            {({ processing, errors }) => (
                <>
                    {Object.entries(values ?? {}).map(([key, value]) => (
                        <input
                            key={key}
                            type="hidden"
                            name={key}
                            value={value}
                        />
                    ))}
                    <Button
                        className="min-h-11"
                        variant={secondary ? 'outline' : 'default'}
                        disabled={processing}
                    >
                        {processing ? 'Saving…' : children}
                    </Button>
                    {Object.entries(errors).map(([key, error]) => (
                        <InputError key={key} message={error} role="alert" />
                    ))}
                </>
            )}
        </Form>
    );
}

export function TrainingStatus({ status }: { status: BookingStatus }) {
    return (
        <CatalogBadge positive={status === 'reserved' || status === 'attended'}>
            <span className="capitalize">{status}</span>
        </CatalogBadge>
    );
}

export function SessionDetails({ session }: { session: TrainingSession }) {
    return (
        <dl className="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
            <div>
                <dt className="text-muted-foreground">Manila time</dt>
                <dd>
                    {timeLabel(session.starts_at)}–{localTime(session.ends_at)}{' '}
                    ·{' '}
                    {Math.round(
                        (Date.parse(session.ends_at) -
                            Date.parse(session.starts_at)) /
                            60000,
                    )}{' '}
                    min
                </dd>
            </div>
            <div>
                <dt className="text-muted-foreground">Coach</dt>
                <dd>{session.coach.name}</dd>
            </div>
            <div>
                <dt className="text-muted-foreground">Service</dt>
                <dd>{session.service.name}</dd>
            </div>
            <div>
                <dt className="text-muted-foreground">Venue</dt>
                <dd>{session.venue}</dd>
            </div>
            <div>
                <dt className="text-muted-foreground">Session fee</dt>
                <dd>{pesos(session.fee_cents)}</dd>
            </div>
            <div>
                <dt className="text-muted-foreground">Required equipment</dt>
                <dd className="whitespace-pre-line">
                    {session.equipment || 'None listed'}
                </dd>
            </div>
        </dl>
    );
}

export function BalanceCard({
    balance,
    action,
}: {
    balance: Balance;
    action?: ReactNode;
}) {
    const expired = new Date(balance.expires_at).getTime() <= Date.now();
    return (
        <CatalogPanel>
            <div className="flex flex-wrap items-start justify-between gap-3">
                <h3 className="text-lg font-semibold">
                    {balance.snapshot.name}
                </h3>
                <CatalogBadge
                    positive={!expired && balance.credits_remaining > 0}
                >
                    {expired
                        ? 'Expired'
                        : balance.credits_remaining
                          ? 'Balance available'
                          : 'Used up'}
                </CatalogBadge>
            </div>
            {balance.member && (
                <p className="mt-1 text-sm">
                    {balance.member.user.name} · {balance.member.number}
                </p>
            )}
            <div className="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm">
                <p>
                    <strong className="text-base tabular-nums">
                        {balance.credits_remaining}
                    </strong>{' '}
                    of {balance.credits_granted} remaining
                </p>
                {balance.held !== undefined && (
                    <p>
                        <strong>{balance.held}</strong> held for reservations
                    </p>
                )}
            </div>
            <p
                className={cn(
                    'mt-2 text-sm text-muted-foreground',
                    action && 'mb-3',
                )}
            >
                Expires {timeLabel(balance.expires_at)} Manila time
            </p>
            {action}
        </CatalogPanel>
    );
}
