import { Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import {
    CatalogBadge,
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
    Pager,
} from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import {
    durationLabel,
    offeringStatus,
    offeringType,
    pesos,
} from '@/lib/membership';
import { create, index, show } from '@/routes/admin/offerings';
import type { Offering, PageResults } from '@/types/membership';

export default function Offerings({
    offerings,
    type,
}: {
    offerings: PageResults<Offering>;
    type: string;
}) {
    return (
        <CatalogPage
            title="Plans and day passes"
            description="Manage the offerings members can browse and request."
            action={
                <Button asChild>
                    <Link href={create()}>
                        <Plus aria-hidden /> New offering
                    </Link>
                </Button>
            }
        >
            <nav className="flex flex-wrap gap-2" aria-label="Offering type">
                {[
                    ['', 'All offerings'],
                    ['membership', 'Membership plans'],
                    ['day_pass', 'Day passes'],
                ].map(([value, label]) => (
                    <Button
                        asChild
                        key={value}
                        variant={type === value ? 'secondary' : 'outline'}
                    >
                        <Link
                            href={index({
                                query: { type: value || undefined },
                            })}
                            aria-current={type === value ? 'page' : undefined}
                        >
                            {label}
                        </Link>
                    </Button>
                ))}
            </nav>
            <CatalogPanel>
                {offerings.data.length ? (
                    <ul className="divide-y">
                        {offerings.data.map((offering) => (
                            <li
                                key={offering.id}
                                className="grid items-center gap-2 py-4 sm:grid-cols-[minmax(0,1fr)_10rem_8rem]"
                            >
                                <div className="min-w-0">
                                    <Link
                                        href={show(offering.id)}
                                        className="font-semibold break-words underline-offset-4 hover:underline"
                                    >
                                        {offering.name}
                                    </Link>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        {offeringType(offering.type)} ·{' '}
                                        {durationLabel(offering)}
                                    </p>
                                </div>
                                <p className="text-sm font-medium tabular-nums">
                                    {pesos(offering.base_price_cents)}
                                </p>
                                <div>
                                    <CatalogBadge
                                        positive={
                                            offering.published &&
                                            !offering.archived_at
                                        }
                                    >
                                        {offeringStatus(offering)}
                                    </CatalogBadge>
                                </div>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <EmptyCatalog>No offerings in this view.</EmptyCatalog>
                )}
                <Pager page={offerings} />
            </CatalogPanel>
        </CatalogPage>
    );
}
