import { Form, Link } from '@inertiajs/react';
import {
    CatalogBadge,
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
    FieldInput,
    FieldSelect,
    Pager,
} from '@/components/membership/catalog';
import { paymentLabels } from '@/components/payments/payment-summary';
import { Button } from '@/components/ui/button';
import { pesos, timeLabel } from '@/lib/membership';
import { index, show } from '@/routes/admin/payments';
import { index as cash } from '@/routes/admin/payments/cash';
import type { PageResults } from '@/types/membership';
import type { Payment, PaymentMethod, PaymentStatus } from '@/types/payments';

export default function Payments({
    payments,
    filters,
    methods,
}: {
    payments: PageResults<Payment>;
    filters: {
        search?: string;
        status: PaymentStatus | 'all';
        method?: number;
    };
    methods: Pick<PaymentMethod, 'id' | 'name'>[];
}) {
    return (
        <CatalogPage
            title="Payments"
            description="Review manually submitted payments and find previous transactions."
            action={
                <Button asChild>
                    <Link href={cash()}>Record front-desk cash</Link>
                </Button>
            }
        >
            <CatalogPanel>
                <Form
                    {...index.form()}
                    className="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-4"
                >
                    {({ processing }) => (
                        <>
                            <FieldInput
                                id="payment-search"
                                name="search"
                                label="Search"
                                type="search"
                                placeholder="Member name, number or reference"
                                defaultValue={filters.search ?? ''}
                            />
                            <FieldSelect
                                id="payment-status"
                                name="status"
                                label="Status"
                                defaultValue={filters.status}
                            >
                                <option value="all">All transactions</option>
                                {Object.entries(paymentLabels).map(
                                    ([value, label]) => (
                                        <option value={value} key={value}>
                                            {label}
                                        </option>
                                    ),
                                )}
                            </FieldSelect>
                            <FieldSelect
                                id="payment-method-filter"
                                name="method"
                                label="Method"
                                defaultValue={filters.method ?? ''}
                            >
                                <option value="">Any method</option>
                                {methods.map((method) => (
                                    <option key={method.id} value={method.id}>
                                        {method.name}
                                    </option>
                                ))}
                            </FieldSelect>
                            <Button className="h-11" disabled={processing}>
                                {processing ? 'Searching…' : 'Apply filters'}
                            </Button>
                        </>
                    )}
                </Form>
            </CatalogPanel>
            <CatalogPanel
                title={
                    filters.status === 'pending'
                        ? 'Verification queue'
                        : 'Transaction directory'
                }
            >
                {payments.data.length ? (
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <caption className="sr-only">
                                Gym payment records
                            </caption>
                            <thead className="border-b text-muted-foreground">
                                <tr>
                                    <th scope="col" className="p-3">
                                        Payment
                                    </th>
                                    <th scope="col" className="p-3">
                                        Member
                                    </th>
                                    <th scope="col" className="p-3">
                                        Method
                                    </th>
                                    <th scope="col" className="p-3">
                                        Amount
                                    </th>
                                    <th scope="col" className="p-3">
                                        Status
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {payments.data.map((payment) => (
                                    <tr key={payment.id}>
                                        <td className="p-3">
                                            <Link
                                                className="font-semibold underline-offset-4 hover:underline"
                                                href={show(payment.id)}
                                            >
                                                #{payment.id} ·{' '}
                                                {
                                                    payment.purchase.snapshot
                                                        .offering.name
                                                }
                                            </Link>
                                            <p className="mt-1 text-xs text-muted-foreground">
                                                {timeLabel(payment.created_at)}
                                            </p>
                                        </td>
                                        <td className="p-3">
                                            {payment.purchase.member?.user.name}
                                            <p className="text-xs text-muted-foreground">
                                                {
                                                    payment.purchase.member
                                                        ?.number
                                                }
                                            </p>
                                        </td>
                                        <td className="p-3">
                                            {payment.method_snapshot.name}
                                        </td>
                                        <td className="p-3 font-medium tabular-nums">
                                            {pesos(payment.amount_cents)}
                                        </td>
                                        <td className="p-3">
                                            <CatalogBadge
                                                positive={
                                                    payment.status ===
                                                    'confirmed'
                                                }
                                            >
                                                {paymentLabels[payment.status]}
                                            </CatalogBadge>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                ) : (
                    <EmptyCatalog>
                        No payments match these filters.
                    </EmptyCatalog>
                )}
                <Pager page={payments} />
            </CatalogPanel>
        </CatalogPage>
    );
}
