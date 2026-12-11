import { Form, Link } from '@inertiajs/react';
import {
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
    FieldInput,
    Pager,
} from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import { pesos } from '@/lib/membership';
import { create, index } from '@/routes/admin/payments/cash';
import type { PageResults } from '@/types/membership';
import type { PaymentPurchase } from '@/types/payments';

export default function CashRequests({
    purchases,
    search,
    cashAvailable,
}: {
    purchases: PageResults<PaymentPurchase>;
    search: string;
    cashAvailable: boolean;
}) {
    return (
        <CatalogPage
            title="Front-desk cash"
            description="Find the member’s purchase request before recording funds."
        >
            <CatalogPanel>
                {!cashAvailable && (
                    <p className="mb-4 text-sm text-muted-foreground">
                        Enable the cash method before recording front-desk
                        payments.
                    </p>
                )}
                <Form
                    {...index.form()}
                    className="mb-4 grid max-w-lg items-end gap-3 sm:grid-cols-[1fr_auto]"
                >
                    {({ processing }) => (
                        <>
                            <FieldInput
                                id="cash-search"
                                name="search"
                                label="Member name or number"
                                defaultValue={search}
                                type="search"
                            />
                            <Button disabled={processing} className="h-11">
                                Search requests
                            </Button>
                        </>
                    )}
                </Form>
                {purchases.data.length ? (
                    <ul className="divide-y">
                        {purchases.data.map((item) => (
                            <li
                                className="flex flex-wrap items-center justify-between gap-3 py-4"
                                key={item.id}
                            >
                                <div className="min-w-0">
                                    <p className="font-semibold break-words">
                                        {item.member?.user.name} ·{' '}
                                        {item.member?.number}
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        Request #{item.id} ·{' '}
                                        {item.snapshot.offering.name} ·{' '}
                                        {pesos(item.total_cents)}
                                    </p>
                                </div>
                                {cashAvailable && (
                                    <Button asChild variant="outline">
                                        <Link href={create(item.id)}>
                                            Record cash
                                        </Link>
                                    </Button>
                                )}
                            </li>
                        ))}
                    </ul>
                ) : (
                    <EmptyCatalog>
                        No eligible pending requests found.
                    </EmptyCatalog>
                )}
                <Pager page={purchases} />
            </CatalogPanel>
        </CatalogPage>
    );
}
