import { Link, usePage } from '@inertiajs/react';
import {
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
    Pager,
} from '@/components/membership/catalog';
import { dateLabel, pesos } from '@/lib/membership';
import { show as adminReceipt } from '@/routes/admin/receipts';
import { show as memberReceipt } from '@/routes/member/receipts';
import type { PageResults } from '@/types/membership';
import type { Receipt } from '@/types/payments';

export default function ReceiptList({
    receipts,
}: {
    receipts: PageResults<Receipt>;
}) {
    const { auth } = usePage().props;
    const admin = auth.user?.role === 'admin';

    return (
        <CatalogPage
            title="Receipt history"
            description="Print or review payment acknowledgments for confirmed transactions."
        >
            <CatalogPanel>
                {receipts.data.length ? (
                    <ul className="divide-y">
                        {receipts.data.map((receipt) => (
                            <li
                                className="flex flex-wrap items-start justify-between gap-3 py-4"
                                key={receipt.id}
                            >
                                <div className="min-w-0">
                                    <Link
                                        className="font-semibold underline-offset-4 hover:underline"
                                        href={
                                            admin
                                                ? adminReceipt(receipt.id)
                                                : memberReceipt(receipt.id)
                                        }
                                    >
                                        {receipt.number}
                                    </Link>
                                    <p className="mt-1 text-sm break-words text-muted-foreground">
                                        {admin &&
                                            receipt.snapshot.member.name +
                                                ' · '}
                                        {receipt.snapshot.offering.name}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {dateLabel(receipt.business_date)}
                                    </p>
                                </div>
                                <span className="font-semibold tabular-nums">
                                    {pesos(receipt.amount_cents)}
                                </span>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <EmptyCatalog>
                        There are no confirmed receipts.
                    </EmptyCatalog>
                )}
                <Pager page={receipts} />
            </CatalogPanel>
        </CatalogPage>
    );
}
