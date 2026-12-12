import { Link } from '@inertiajs/react';
import {
    CatalogPage,
    EmptyCatalog,
    Pager,
} from '@/components/membership/catalog';
import AdminTrainingNav from '@/components/training/admin-nav';
import { BalanceCard } from '@/components/training/ui';
import { Button } from '@/components/ui/button';
import { show } from '@/routes/admin/training/balances';
import type { PageResults } from '@/types/membership';
import type { Balance } from '@/types/training';

export default function Balances({
    balances,
}: {
    balances: PageResults<Balance>;
}) {
    return (
        <CatalogPage title="Prepaid session balances">
            <AdminTrainingNav current="balances" />
            {!balances.data.length && (
                <EmptyCatalog>
                    No training packages have been activated.
                </EmptyCatalog>
            )}
            <div className="grid gap-4 md:grid-cols-2">
                {balances.data.map((balance) => (
                    <BalanceCard
                        key={balance.id}
                        balance={balance}
                        action={
                            <Button asChild variant="outline">
                                <Link href={show(balance.id)}>
                                    Deduction history
                                </Link>
                            </Button>
                        }
                    />
                ))}
            </div>
            <Pager page={balances} />
        </CatalogPage>
    );
}
