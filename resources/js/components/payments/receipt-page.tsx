import { Head, Link, usePage } from '@inertiajs/react';
import { Printer } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { Button } from '@/components/ui/button';
import { dateLabel, offeringType, pesos, timeLabel } from '@/lib/membership';
import { index as adminReceipts } from '@/routes/admin/receipts';
import { index as memberReceipts } from '@/routes/member/receipts';
import type { Receipt } from '@/types/payments';

export default function ReceiptPage({ receipt }: { receipt: Receipt }) {
    const { auth } = usePage().props;
    const {
        member,
        offering,
        payment_method: method,
        verifier,
        period,
    } = receipt.snapshot;

    return (
        <>
            <Head title={receipt.number} />
            <div className="mb-5 flex flex-wrap gap-3">
                <Button asChild variant="outline">
                    <Link
                        href={
                            auth.user?.role === 'admin'
                                ? adminReceipts()
                                : memberReceipts()
                        }
                    >
                        Receipt history
                    </Link>
                </Button>
                <Button onClick={() => window.print()}>
                    <Printer aria-hidden /> Print receipt
                </Button>
            </div>
            <article
                data-print-receipt
                className="max-w-2xl rounded-lg border bg-card px-5 py-7 sm:px-8"
            >
                <header className="flex flex-wrap justify-between gap-5 border-b pb-6">
                    <div>
                        <AppLogo className="h-20 print:[print-color-adjust:exact]" />
                        <h1 className="mt-4 text-3xl font-semibold tracking-tight">
                            Payment receipt
                        </h1>
                        <p className="mt-2 font-mono text-sm">
                            {receipt.number}
                        </p>
                    </div>
                    <div className="self-end">
                        <p className="text-sm text-muted-foreground">
                            Amount confirmed
                        </p>
                        <p className="mt-1 text-3xl font-semibold tabular-nums">
                            {pesos(receipt.amount_cents)}
                        </p>
                    </div>
                </header>
                <dl className="mt-6 grid gap-5 text-sm sm:grid-cols-2">
                    <div>
                        <dt className="text-muted-foreground">Member</dt>
                        <dd className="font-medium break-words">
                            {member.name} · {member.number}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Service</dt>
                        <dd className="font-medium break-words">
                            {offering.name} · {offeringType(offering.type)}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">
                            Payment method
                        </dt>
                        <dd className="font-medium">{method.name}</dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Verified by</dt>
                        <dd className="font-medium break-words">
                            {verifier.name}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Confirmed</dt>
                        <dd>{timeLabel(receipt.confirmed_at)} Manila time</dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Business date</dt>
                        <dd>{dateLabel(receipt.business_date)}</dd>
                    </div>
                    <div className="sm:col-span-2">
                        <dt className="text-muted-foreground">
                            Entitlement period
                        </dt>
                        <dd>
                            {timeLabel(period.starts_at)} to{' '}
                            {timeLabel(period.expires_at)} Manila time
                        </dd>
                    </div>
                </dl>
                <p className="mt-6 border-t pt-4 text-sm text-muted-foreground">
                    Internal payment acknowledgment.
                </p>
            </article>
        </>
    );
}
