import { Form, Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import {
    CatalogPage,
    CatalogPanel,
    FieldText,
} from '@/components/membership/catalog';
import PaymentSummary, {
    paymentLabels,
} from '@/components/payments/payment-summary';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { pesos, timeLabel } from '@/lib/membership';
import { confirm, evidence, index, reject } from '@/routes/admin/payments';
import { show as receipt } from '@/routes/admin/receipts';
import type { Payment, PaymentStatus } from '@/types/payments';

export default function AdminPayment({
    payment,
    hasEvidence,
    canConfirm,
    history,
}: {
    payment: Payment;
    hasEvidence: boolean;
    canConfirm: boolean;
    history: {
        status: PaymentStatus;
        actor: string;
        created_at: string;
        reason: string | null;
    }[];
}) {
    const member = payment.purchase.member;
    const archived = Boolean(member?.archived_at);

    return (
        <CatalogPage
            title={'Payment #' + payment.id}
            description={
                member ? member.user.name + ' · ' + member.number : undefined
            }
            action={
                <Button variant="outline" asChild>
                    <Link href={index()}>Back to payments</Link>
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
            {payment.status === 'pending' && (
                <CatalogPanel title="Verification">
                    {!canConfirm && (
                        <p className="mb-4 text-sm text-muted-foreground">
                            Configure an approved fulfillment policy before
                            confirming payments.
                        </p>
                    )}
                    {archived && (
                        <p className="mb-4 text-sm text-muted-foreground">
                            This member’s account is archived.
                        </p>
                    )}
                    <div className="flex flex-wrap gap-2">
                        {canConfirm && !archived && (
                            <ReviewDialog payment={payment} approving />
                        )}
                        <ReviewDialog payment={payment} approving={false} />
                    </div>
                </CatalogPanel>
            )}
            <CatalogPanel title="Status history">
                <ol className="divide-y">
                    {history.map((event, position) => (
                        <li key={position} className="py-3 text-sm">
                            <p className="font-semibold">
                                {paymentLabels[event.status]} · {event.actor}
                            </p>
                            <p className="text-muted-foreground">
                                {timeLabel(event.created_at)} Manila time
                            </p>
                            {event.reason && (
                                <p className="mt-1 break-words">
                                    {event.reason}
                                </p>
                            )}
                        </li>
                    ))}
                </ol>
            </CatalogPanel>
        </CatalogPage>
    );
}

function ReviewDialog({
    payment,
    approving,
}: {
    payment: Payment;
    approving: boolean;
}) {
    const title = approving ? 'Confirm payment' : 'Reject payment';

    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button
                    variant={approving ? 'default' : 'outline'}
                    className="h-11"
                >
                    {title}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>
                        {approving
                            ? 'Confirm receipt of ' +
                              pesos(payment.amount_cents) +
                              '. The saved offering terms will be used to issue the entitlement and receipt.'
                            : 'The member will see the reason for this decision.'}
                    </DialogDescription>
                </DialogHeader>
                <Form
                    {...(approving
                        ? confirm.form(payment.id)
                        : reject.form(payment.id))}
                    className="space-y-4"
                    disableWhileProcessing
                >
                    {({ processing, errors }) => (
                        <>
                            {approving ? (
                                <>
                                    <label className="flex min-h-11 items-center gap-3 text-sm">
                                        <input
                                            type="checkbox"
                                            name="funds_verified"
                                            required
                                            value="1"
                                            className="size-5 shrink-0 accent-primary"
                                        />
                                        I verified that the full amount was
                                        received.
                                    </label>
                                    <InputError
                                        message={errors.funds_verified}
                                    />
                                </>
                            ) : (
                                <FieldText
                                    id="rejection-reason"
                                    name="reason"
                                    label="Reason for rejection"
                                    required
                                    maxLength={1000}
                                    error={errors.reason}
                                />
                            )}
                            <InputError message={errors.decision} />
                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button variant="outline" type="button">
                                        Cancel
                                    </Button>
                                </DialogClose>
                                <Button
                                    disabled={processing}
                                    variant={
                                        approving ? 'default' : 'destructive'
                                    }
                                >
                                    {processing ? 'Recording…' : title}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
