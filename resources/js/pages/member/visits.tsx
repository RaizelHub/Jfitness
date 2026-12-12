import { Link } from '@inertiajs/react';
import MemberVisitList from '@/components/entry/member-visit-list';
import {
    CatalogPage,
    CatalogPanel,
    Pager,
} from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import { show as card } from '@/routes/member/qr-card';
import type { Visit } from '@/types/entry';
import type { PageResults } from '@/types/membership';

export default function MemberVisits({
    visits,
}: {
    visits: PageResults<Visit>;
}) {
    return (
        <CatalogPage
            title="Visit history"
            action={
                <Button variant="outline" asChild>
                    <Link href={card()}>Membership QR</Link>
                </Button>
            }
        >
            <CatalogPanel>
                <p className="text-sm text-muted-foreground">
                    Total recorded visits
                </p>
                <p className="mt-1 text-3xl font-semibold tabular-nums">
                    {visits.total}
                </p>
            </CatalogPanel>
            <CatalogPanel title="Gym check-ins">
                <MemberVisitList visits={visits.data} />
                <Pager page={visits} />
            </CatalogPanel>
        </CatalogPage>
    );
}
