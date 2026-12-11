import { Form, Link } from '@inertiajs/react';
import { useState } from 'react';
import {
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
    FieldInput,
    FieldSelect,
} from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import { pesos } from '@/lib/membership';
import { index, store } from '@/routes/member/payments';
import type { PaymentMethod, PaymentPurchase } from '@/types/payments';

export default function SubmitPayment({
    purchase,
    underReview,
    methods,
}: {
    purchase: PaymentPurchase;
    underReview: boolean;
    methods: PaymentMethod[];
}) {
    const [methodId, setMethodId] = useState('');
    const method = methods.find((item) => String(item.id) === methodId);

    return (
        <CatalogPage
            title="Payment options"
            description={
                purchase.snapshot.offering.name + ' · Request #' + purchase.id
            }
            action={
                <Button variant="outline" asChild>
                    <Link href={index()}>Back to payments</Link>
                </Button>
            }
        >
            <CatalogPanel className="max-w-2xl">
                <p className="text-sm text-muted-foreground">Amount due</p>
                <p className="mt-1 text-3xl font-semibold tabular-nums">
                    {pesos(purchase.total_cents)}
                </p>
                <div className="mt-5 border-t pt-5">
                    {purchase.status === 'paid' || underReview ? (
                        <p className="text-sm text-muted-foreground">
                            {purchase.status === 'paid'
                                ? 'This request is already paid.'
                                : 'A payment is already under review for this request.'}
                        </p>
                    ) : methods.length ? (
                        <Form
                            {...store.form(purchase.id)}
                            className="space-y-4"
                            disableWhileProcessing
                        >
                            {({ errors, processing }) => (
                                <>
                                    <FieldSelect
                                        id="payment-method"
                                        label="Payment method"
                                        name="payment_method_id"
                                        value={methodId}
                                        onChange={(event) =>
                                            setMethodId(
                                                event.currentTarget.value,
                                            )
                                        }
                                        required
                                        error={errors.payment_method_id}
                                    >
                                        <option value="" disabled>
                                            Select a payment method
                                        </option>
                                        {methods.map((item) => (
                                            <option
                                                key={item.id}
                                                value={item.id}
                                            >
                                                {item.name}
                                            </option>
                                        ))}
                                    </FieldSelect>
                                    {method?.instructions && (
                                        <p className="rounded-md bg-muted p-3 text-sm leading-relaxed break-words whitespace-pre-line">
                                            {method.instructions}
                                        </p>
                                    )}
                                    {method?.channel === 'cash' && (
                                        <p className="text-sm text-muted-foreground">
                                            Bring your request number to the gym
                                            front desk. Staff will record the
                                            cash payment.
                                        </p>
                                    )}
                                    {method && method.channel !== 'cash' && (
                                        <>
                                            <FieldInput
                                                id="payment-reference"
                                                name="reference"
                                                label={
                                                    method.requires_reference
                                                        ? 'Payment reference'
                                                        : 'Payment reference (optional)'
                                                }
                                                required={
                                                    method.requires_reference
                                                }
                                                maxLength={100}
                                                error={errors.reference}
                                            />
                                            <FieldInput
                                                id="payment-evidence"
                                                name="evidence"
                                                type="file"
                                                label={
                                                    method.requires_evidence
                                                        ? 'Payment evidence'
                                                        : 'Payment evidence (optional)'
                                                }
                                                accept="image/jpeg,image/png,image/webp"
                                                required={
                                                    method.requires_evidence
                                                }
                                                error={errors.evidence}
                                            />
                                            <p className="text-xs text-muted-foreground">
                                                JPEG, PNG or WebP up to 5 MB.
                                                Only you and authorized gym
                                                staff can view the evidence.
                                            </p>
                                            <Button
                                                className="h-11"
                                                disabled={processing}
                                            >
                                                {processing
                                                    ? 'Submitting…'
                                                    : 'Submit for review'}
                                            </Button>
                                        </>
                                    )}
                                </>
                            )}
                        </Form>
                    ) : (
                        <EmptyCatalog>
                            The gym has not enabled any payment methods.
                        </EmptyCatalog>
                    )}
                </div>
            </CatalogPanel>
        </CatalogPage>
    );
}
