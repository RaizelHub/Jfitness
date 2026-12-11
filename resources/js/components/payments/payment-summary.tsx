import { Link } from '@inertiajs/react';
import { CatalogBadge, CatalogPanel } from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import { offeringType, pesos, timeLabel } from '@/lib/membership';
import type { Payment, PaymentStatus } from '@/types/payments';

export const paymentLabels: Record<PaymentStatus, string> = {
    pending: 'Pending review',
    confirmed: 'Confirmed',
    rejected: 'Rejected',
};

export default function PaymentSummary({
    payment,
    evidenceUrl,
    receiptUrl,
}: {
    payment: Payment;
    evidenceUrl?: string;
    receiptUrl?: string;
}) {
    return (
        <CatalogPanel title={payment.purchase.snapshot.offering.name}>
            <div className="flex flex-wrap items-center gap-3">
                <span className="text-2xl font-semibold tabular-nums">
                    {pesos(payment.amount_cents)}
                </span>
                <CatalogBadge positive={payment.status === 'confirmed'}>
                    {paymentLabels[payment.status]}
                </CatalogBadge>
            </div>
            <dl className="mt-5 grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt className="text-muted-foreground">Service</dt>
                    <dd className="font-medium">
                        {offeringType(payment.purchase.snapshot.offering.type)}
                    </dd>
                </div>
                <div>
                    <dt className="text-muted-foreground">Payment method</dt>
                    <dd className="font-medium">
                        {payment.method_snapshot.name}
                    </dd>
                </div>
                <div>
                    <dt className="text-muted-foreground">Submitted</dt>
                    <dd>{timeLabel(payment.created_at)} Manila time</dd>
                </div>
                {payment.reference && (
                    <div>
                        <dt className="text-muted-foreground">Reference</dt>
                        <dd className="break-all">{payment.reference}</dd>
                    </div>
                )}
                {payment.verified_at && (
                    <div>
                        <dt className="text-muted-foreground">Reviewed</dt>
                        <dd>{timeLabel(payment.verified_at)} Manila time</dd>
                    </div>
                )}
                {payment.verifier && (
                    <div>
                        <dt className="text-muted-foreground">Reviewed by</dt>
                        <dd>{payment.verifier.name}</dd>
                    </div>
                )}
            </dl>
            {payment.rejection_reason && (
                <div className="mt-5 border-t pt-4">
                    <h3 className="text-sm font-semibold">
                        Reason for rejection
                    </h3>
                    <p className="mt-1 text-sm break-words">
                        {payment.rejection_reason}
                    </p>
                </div>
            )}
            {receiptUrl && (
                <Button asChild className="mt-4 h-11">
                    <Link href={receiptUrl}>View receipt</Link>
                </Button>
            )}
            {evidenceUrl && (
                <div className="mt-5 border-t pt-4">
                    <h3 className="mb-3 text-sm font-semibold">
                        Submitted evidence
                    </h3>
                    <img
                        src={evidenceUrl}
                        loading="lazy"
                        alt="Payment evidence submitted for staff review"
                        className="max-h-96 max-w-full rounded-md border object-contain"
                    />
                    <a
                        href={evidenceUrl}
                        target="_blank"
                        rel="noreferrer"
                        className="mt-2 inline-block text-sm font-medium underline"
                    >
                        Open full-size evidence
                    </a>
                </div>
            )}
        </CatalogPanel>
    );
}
