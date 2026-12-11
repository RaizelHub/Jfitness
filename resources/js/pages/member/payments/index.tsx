import { Link } from '@inertiajs/react';
import {
    CatalogBadge,
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
    Pager,
} from '@/components/membership/catalog';
import { paymentLabels } from '@/components/payments/payment-summary';
import { Button } from '@/components/ui/button';
import { pesos, timeLabel } from '@/lib/membership';
import { create, show } from '@/routes/member/payments';
import { index as receipts } from '@/routes/member/receipts';
import type { PageResults } from '@/types/membership';
import type { Payment, PaymentPurchase } from '@/types/payments';

export default function MemberPayments({
    payments,
    pendingPurchases,
}: {
    payments: PageResults<Payment>;
    pendingPurchases: PageResults<PaymentPurchase>;
}) {
    return (
        <CatalogPage
            title="Payments"
            action={
                <Button asChild variant="outline">
                    <Link href={receipts()}>Receipts</Link>
                </Button>
            }
        >
            <CatalogPanel title="Requests awaiting payment">
                {pendingPurchases.data.length ? (
                    <ul className="divide-y">
                        {pendingPurchases.data.map((request) => (
                            <li
                                key={request.id}
                                className="flex flex-wrap items-center justify-between gap-3 py-3"
                            >
                                <div className="min-w-0">
                                    <p className="font-semibold break-words">
                                        {request.snapshot.offering.name}
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        Request #{request.id} ·{' '}
                                        {pesos(request.total_cents)}
                                    </p>
                                </div>
                                <Button asChild className="h-11">
                                    <Link href={create(request.id)}>
                                        Payment options
                                    </Link>
                                </Button>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <EmptyCatalog>
                        No purchase requests are ready for payment.
                    </EmptyCatalog>
                )}
                <Pager page={pendingPurchases} />
            </CatalogPanel>
            <CatalogPanel title="Transaction history">
                {payments.data.length ? (
                    <ul className="divide-y">
                        {payments.data.map((payment) => (
                            <li
                                key={payment.id}
                                className="flex flex-wrap items-start justify-between gap-3 py-4"
                            >
                                <div className="min-w-0">
                                    <Link
                                        className="font-semibold break-words underline-offset-4 hover:underline"
                                        href={show(payment.id)}
                                    >
                                        {
                                            payment.purchase.snapshot.offering
                                                .name
                                        }
                                    </Link>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        {payment.method_snapshot.name} ·{' '}
                                        {timeLabel(payment.created_at)}
                                    </p>
                                </div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="text-sm font-semibold tabular-nums">
                                        {pesos(payment.amount_cents)}
                                    </span>
                                    <CatalogBadge
                                        positive={
                                            payment.status === 'confirmed'
                                        }
                                    >
                                        {paymentLabels[payment.status]}
                                    </CatalogBadge>
                                </div>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <EmptyCatalog>
                        Your submitted payments will appear here.
                    </EmptyCatalog>
                )}
                <Pager page={payments} />
            </CatalogPanel>
        </CatalogPage>
    );
}
