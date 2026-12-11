import { Form, Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { CatalogPage, CatalogPanel } from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import { pesos } from '@/lib/membership';
import { index, store } from '@/routes/admin/payments/cash';
import type { PaymentPurchase } from '@/types/payments';

export default function RecordCash({
    purchase,
    cashAvailable,
}: {
    purchase: PaymentPurchase;
    cashAvailable: boolean;
}) {
    return (
        <CatalogPage
            title="Record cash payment"
            description={
                'Request #' +
                purchase.id +
                ' · ' +
                purchase.snapshot.offering.name
            }
            action={
                <Button asChild variant="outline">
                    <Link href={index()}>Back to cash requests</Link>
                </Button>
            }
        >
            <CatalogPanel className="max-w-2xl">
                <p className="text-sm text-muted-foreground">
                    {purchase.member?.user.name} · {purchase.member?.number}
                </p>
                <p className="mt-2 text-3xl font-semibold tabular-nums">
                    {pesos(purchase.total_cents)}
                </p>
                {cashAvailable ? (
                    <Form
                        {...store.form(purchase.id)}
                        className="mt-5 space-y-4 border-t pt-5"
                    >
                        {({ errors, processing }) => (
                            <>
                                <label className="flex min-h-11 items-center gap-3 text-sm">
                                    <input
                                        type="checkbox"
                                        name="cash_received"
                                        value="1"
                                        required
                                        className="size-5 shrink-0 accent-primary"
                                    />{' '}
                                    I received the full amount at the front
                                    desk.
                                </label>
                                <InputError
                                    message={
                                        errors.cash_received ??
                                        errors.payment_method_id
                                    }
                                />
                                <Button disabled={processing}>
                                    {processing
                                        ? 'Recording…'
                                        : 'Record for verification'}
                                </Button>
                            </>
                        )}
                    </Form>
                ) : (
                    <p className="mt-4 text-sm text-muted-foreground">
                        This request is currently unavailable for cash
                        recording.
                    </p>
                )}
            </CatalogPanel>
        </CatalogPage>
    );
}
