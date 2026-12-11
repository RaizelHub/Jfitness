import { Link } from '@inertiajs/react';
import {
    CatalogBadge,
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
    Pager,
} from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import { dateLabel, promotionLabel } from '@/lib/membership';
import { create, edit } from '@/routes/admin/promotions';
import type { PageResults, SchedulePromotion } from '@/types/membership';

export default function Promotions({
    promotions,
}: {
    promotions: PageResults<SchedulePromotion & { offerings_count: number }>;
}) {
    return (
        <CatalogPage
            title="Promotions"
            description="Manage fixed or percentage discounts for selected offerings."
            action={
                <Button asChild>
                    <Link href={create()}>New promotion</Link>
                </Button>
            }
        >
            <CatalogPanel>
                {promotions.data.length ? (
                    <ul className="divide-y">
                        {promotions.data.map((promotion) => (
                            <li
                                key={promotion.id}
                                className="grid items-start gap-2 py-4 sm:grid-cols-[1fr_9rem_6rem]"
                            >
                                <div className="min-w-0">
                                    <Link
                                        href={edit(promotion.id)}
                                        className="font-semibold break-words underline-offset-4 hover:underline"
                                    >
                                        {promotion.name}
                                    </Link>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        {dateLabel(promotion.starts_on)} to{' '}
                                        {dateLabel(promotion.ends_on)} ·{' '}
                                        {promotion.offerings_count} offerings
                                    </p>
                                </div>
                                <p className="text-sm font-medium">
                                    {promotionLabel(promotion)}
                                </p>
                                <div>
                                    <CatalogBadge positive={promotion.active}>
                                        {promotion.active
                                            ? 'Enabled'
                                            : 'Disabled'}
                                    </CatalogBadge>
                                </div>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <EmptyCatalog>No promotions are configured.</EmptyCatalog>
                )}
                <Pager page={promotions} />
            </CatalogPanel>
        </CatalogPage>
    );
}
