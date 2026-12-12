import { Link } from '@inertiajs/react';
import {
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
    Pager,
} from '@/components/membership/catalog';
import { BalanceCard } from '@/components/training/ui';
import { Button } from '@/components/ui/button';
import { timeLabel } from '@/lib/membership';
import { index } from '@/routes/admin/training/balances';
import type { PageResults } from '@/types/membership';
import type { Balance, Deduction } from '@/types/training';

export default function BalanceDetails({
    balance,
    deductions,
}: {
    balance: Balance;
    deductions: PageResults<Deduction>;
}) {
    return (
        <CatalogPage
            title="Deduction history"
            action={
                <Button variant="outline" asChild>
                    <Link href={index()}>Prepaid balances</Link>
                </Button>
            }
        >
            <BalanceCard balance={balance} />
            <CatalogPanel title="Attendance deductions">
                {!deductions.data.length && (
                    <EmptyCatalog>No credits have been deducted.</EmptyCatalog>
                )}
                <ul className="divide-y">
                    {deductions.data.map((deduction) => (
                        <li
                            key={deduction.id}
                            className="flex flex-wrap justify-between gap-2 py-3 text-sm first:pt-0 last:pb-0"
                        >
                            <div>
                                <strong>
                                    Booking #
                                    {deduction.attendance?.session_booking_id}
                                </strong>
                                <p className="text-muted-foreground">
                                    {timeLabel(deduction.deducted_at)} Manila
                                    time
                                </p>
                            </div>
                            <p className="tabular-nums">
                                Balance {deduction.balance_before} →{' '}
                                {deduction.balance_after}
                            </p>
                        </li>
                    ))}
                </ul>
                <Pager page={deductions} />
            </CatalogPanel>
        </CatalogPage>
    );
}
