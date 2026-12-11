import { Link } from '@inertiajs/react';
import { CatalogPage } from '@/components/membership/catalog';
import PaymentSummary from '@/components/payments/payment-summary';
import { Button } from '@/components/ui/button';
import { create, evidence, index } from '@/routes/member/payments';
import { show as receipt } from '@/routes/member/receipts';
import type { Payment } from '@/types/payments';

export default function MemberPayment({
    payment,
    hasEvidence,
}: {
    payment: Payment;
    hasEvidence: boolean;
}) {
    return (
        <CatalogPage
            title={'Payment #' + payment.id}
            action={
                <Button asChild variant="outline">
                    <Link href={index()}>Transaction history</Link>
                </Button>
            }
        >
            <PaymentSummary
                payment={payment}
                evidenceUrl={hasEvidence ? evidence.url(payment.id) : undefined}
                receiptUrl={
                    payment.receipt
                        ? receipt.url(payment.receipt.id)
                        : undefined
                }
            />
            {payment.status === 'rejected' &&
                payment.purchase.status === 'pending_payment' && (
                    <Button asChild className="h-11">
                        <Link href={create(payment.purchase_request_id)}>
                            Return to payment options
                        </Link>
                    </Button>
                )}
        </CatalogPage>
    );
}
