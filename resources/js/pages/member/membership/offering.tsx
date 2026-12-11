import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import {
    CatalogBadge,
    CatalogPage,
    CatalogPanel,
    FieldSelect,
} from '@/components/membership/catalog';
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
import { durationLabel, offeringType, pesos } from '@/lib/membership';
import { index, purchase } from '@/routes/member/membership';
import type { Offering, PriceChoice } from '@/types/membership';

export default function MemberOffering({
    offering,
    prices,
    canRenew,
    pending,
}: {
    offering: Offering;
    prices: Record<string, PriceChoice> & { base: PriceChoice };
    canRenew: boolean;
    pending: boolean;
}) {
    const [confirming, setConfirming] = useState(false);
    const form = useForm({
        price_option: 'base',
        expected_price_cents: prices.base.price_cents,
        purpose: 'purchase',
    });
    const price = prices[form.data.price_option];

    return (
        <CatalogPage
            title={offering.name}
            description={offeringType(offering.type)}
            action={
                <Button variant="outline" asChild>
                    <Link
                        href={index({
                            query: {
                                tab:
                                    offering.type === 'day_pass'
                                        ? 'passes'
                                        : 'plans',
                            },
                        })}
                    >
                        Back to offerings
                    </Link>
                </Button>
            }
        >
            <CatalogPanel>
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p className="text-3xl font-semibold tabular-nums">
                            {pesos(offering.base_price_cents)}
                        </p>
                        <p className="text-sm text-muted-foreground">
                            Base price
                        </p>
                    </div>
                    <CatalogBadge>{durationLabel(offering)}</CatalogBadge>
                </div>
                {offering.description && (
                    <p className="mt-4 text-sm leading-relaxed break-words whitespace-pre-line">
                        {offering.description}
                    </p>
                )}
                <dl className="mt-5 grid gap-4 border-t pt-4 text-sm sm:grid-cols-2">
                    {offering.benefits && (
                        <div>
                            <dt className="font-semibold">Benefits</dt>
                            <dd className="mt-1 leading-relaxed break-words whitespace-pre-line text-muted-foreground">
                                {offering.benefits}
                            </dd>
                        </div>
                    )}
                    <div>
                        <dt className="font-semibold">Entry privileges</dt>
                        <dd className="mt-1 leading-relaxed break-words whitespace-pre-line text-muted-foreground">
                            {offering.entry_privileges}
                        </dd>
                    </div>
                </dl>
            </CatalogPanel>
            <CatalogPanel
                title={
                    pending
                        ? 'Request pending payment'
                        : 'Request this offering'
                }
            >
                {pending ? (
                    <>
                        <p className="text-sm text-muted-foreground">
                            Your existing request is awaiting payment
                            confirmation.
                        </p>
                        <Button className="mt-4 h-11" asChild>
                            <Link href={index()}>View purchase requests</Link>
                        </Button>
                    </>
                ) : (
                    <div className="space-y-4">
                        <FieldSelect
                            id="price-option"
                            label="Price option"
                            value={form.data.price_option}
                            error={form.errors.price_option}
                            onChange={(event) => {
                                const choice = event.currentTarget.value;
                                form.setData('price_option', choice);
                                form.setData(
                                    'expected_price_cents',
                                    prices[choice].price_cents,
                                );
                                form.clearErrors('price_option');
                            }}
                        >
                            {Object.entries(prices).map(([id, option]) => (
                                <option key={id} value={id}>
                                    {option.label} · {pesos(option.price_cents)}
                                </option>
                            ))}
                        </FieldSelect>
                        {canRenew && (
                            <FieldSelect
                                id="request-purpose"
                                label="Request type"
                                value={form.data.purpose}
                                error={form.errors.purpose}
                                onChange={(event) =>
                                    form.setData(
                                        'purpose',
                                        event.currentTarget.value,
                                    )
                                }
                            >
                                <option value="purchase">Purchase</option>
                                <option value="renewal">Renewal</option>
                            </FieldSelect>
                        )}
                        <p className="text-sm leading-relaxed text-muted-foreground">
                            This request stays pending until payment is
                            confirmed. Gym entry requires an active entitlement.
                        </p>
                        <Dialog open={confirming} onOpenChange={setConfirming}>
                            <DialogTrigger asChild>
                                <Button
                                    className="h-11"
                                    disabled={form.processing || !price}
                                >
                                    Review request
                                </Button>
                            </DialogTrigger>
                            <DialogContent>
                                <DialogHeader>
                                    <DialogTitle>
                                        Confirm {form.data.purpose} request
                                    </DialogTitle>
                                    <DialogDescription>
                                        Submit {offering.name} at{' '}
                                        {price
                                            ? pesos(price.price_cents)
                                            : 'the selected price'}
                                        . The request will be pending payment.
                                    </DialogDescription>
                                </DialogHeader>
                                <InputError
                                    message={
                                        form.errors.price_option ??
                                        form.errors.expected_price_cents ??
                                        form.errors.purpose
                                    }
                                />
                                <DialogFooter>
                                    <DialogClose asChild>
                                        <Button type="button" variant="outline">
                                            Cancel
                                        </Button>
                                    </DialogClose>
                                    <Button
                                        disabled={form.processing || !price}
                                        onClick={() =>
                                            form.post(
                                                purchase.url(offering.id),
                                                {
                                                    onSuccess: () =>
                                                        setConfirming(false),
                                                },
                                            )
                                        }
                                    >
                                        {form.processing
                                            ? 'Submitting…'
                                            : 'Submit request'}
                                    </Button>
                                </DialogFooter>
                            </DialogContent>
                        </Dialog>
                    </div>
                )}
            </CatalogPanel>
        </CatalogPage>
    );
}
