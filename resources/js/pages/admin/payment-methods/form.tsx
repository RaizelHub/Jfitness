import { Form, Link } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import {
    CatalogPage,
    CatalogPanel,
    FieldInput,
    FieldSelect,
    FieldText,
} from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import { index, store, update } from '@/routes/admin/payment-methods';
import type { PaymentChannel, PaymentMethod } from '@/types/payments';

export default function MethodForm({
    method,
    channels,
    hasPayments,
}: {
    method: PaymentMethod | null;
    channels: Record<PaymentChannel, string>;
    hasPayments: boolean;
}) {
    const [channel, setChannel] = useState<PaymentChannel>(
        method?.channel ?? 'cash',
    );

    return (
        <CatalogPage
            title={method ? 'Edit payment method' : 'New payment method'}
        >
            <CatalogPanel className="max-w-2xl">
                <Form
                    {...(method ? update.form(method.id) : store.form())}
                    className="space-y-5"
                    disableWhileProcessing
                >
                    {({ errors, processing }) => (
                        <>
                            {method && (
                                <input
                                    type="hidden"
                                    name="channel"
                                    value={channel}
                                />
                            )}
                            <FieldSelect
                                id="payment-channel"
                                name={method ? undefined : 'channel'}
                                label="Payment channel"
                                disabled={Boolean(method)}
                                value={channel}
                                onChange={(event) =>
                                    setChannel(
                                        event.currentTarget
                                            .value as PaymentChannel,
                                    )
                                }
                                error={errors.channel}
                            >
                                {Object.entries(channels).map(([key, name]) => (
                                    <option key={key} value={key}>
                                        {name}
                                    </option>
                                ))}
                            </FieldSelect>
                            <FieldInput
                                id="payment-method-name"
                                name="name"
                                label="Display name"
                                defaultValue={method?.name}
                                required
                                maxLength={100}
                                error={errors.name}
                            />
                            <FieldText
                                id="payment-instructions"
                                name="instructions"
                                label="Instructions shown to members"
                                defaultValue={method?.instructions ?? ''}
                                maxLength={2000}
                                error={errors.instructions}
                            />
                            <FieldSelect
                                id="method-active"
                                name="active"
                                label="Availability"
                                defaultValue={method?.active ? '1' : '0'}
                                error={errors.active}
                            >
                                <option value="0">Inactive</option>
                                <option value="1">Active</option>
                            </FieldSelect>
                            {channel === 'cash' ? (
                                <>
                                    <input
                                        type="hidden"
                                        name="requires_reference"
                                        value="0"
                                    />
                                    <input
                                        type="hidden"
                                        name="requires_evidence"
                                        value="0"
                                    />
                                    <input
                                        type="hidden"
                                        name="unique_reference"
                                        value="0"
                                    />
                                    <p className="text-sm text-muted-foreground">
                                        Cash is recorded by gym staff at the
                                        front desk.
                                    </p>
                                </>
                            ) : (
                                <div className="grid gap-4 border-t pt-5 sm:grid-cols-2">
                                    <FieldSelect
                                        id="method-reference"
                                        name="requires_reference"
                                        label="Payment reference"
                                        defaultValue={
                                            method?.requires_reference
                                                ? '1'
                                                : '0'
                                        }
                                        error={errors.requires_reference}
                                    >
                                        <option value="0">Optional</option>
                                        <option value="1">Required</option>
                                    </FieldSelect>
                                    <FieldSelect
                                        id="method-evidence"
                                        name="requires_evidence"
                                        label="Evidence image"
                                        defaultValue={
                                            method?.requires_evidence
                                                ? '1'
                                                : '0'
                                        }
                                        error={errors.requires_evidence}
                                    >
                                        <option value="0">Optional</option>
                                        <option value="1">Required</option>
                                    </FieldSelect>
                                    {hasPayments && (
                                        <input
                                            type="hidden"
                                            name="unique_reference"
                                            value={
                                                method?.unique_reference
                                                    ? '1'
                                                    : '0'
                                            }
                                        />
                                    )}
                                    <FieldSelect
                                        id="method-unique"
                                        name={
                                            hasPayments
                                                ? undefined
                                                : 'unique_reference'
                                        }
                                        label="Reference uniqueness"
                                        defaultValue={
                                            method?.unique_reference ? '1' : '0'
                                        }
                                        disabled={hasPayments}
                                        error={errors.unique_reference}
                                    >
                                        <option value="0">
                                            References may repeat
                                        </option>
                                        <option value="1">
                                            One use per channel
                                        </option>
                                    </FieldSelect>
                                    {hasPayments && (
                                        <p className="self-end text-sm text-muted-foreground">
                                            Uniqueness is fixed after the first
                                            payment.
                                        </p>
                                    )}
                                </div>
                            )}
                            <InputError message={errors.method} />
                            <div className="flex flex-wrap gap-2 border-t pt-4">
                                <Button disabled={processing}>
                                    {processing ? 'Saving…' : 'Save method'}
                                </Button>
                                <Button asChild variant="outline">
                                    <Link href={index()}>Cancel</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </CatalogPanel>
        </CatalogPage>
    );
}
