import { EmptyCatalog } from '@/components/membership/catalog';
import { dateLabel, timeLabel } from '@/lib/membership';
import type { Visit } from '@/types/entry';

export default function MemberVisitList({ visits }: { visits: Visit[] }) {
    if (visits.length === 0)
        return (
            <EmptyCatalog>You have no recorded gym visits yet.</EmptyCatalog>
        );

    return (
        <ul className="divide-y">
            {visits.map((visit) => (
                <li key={visit.id} className="py-3 first:pt-0 last:pb-0">
                    <p className="text-sm font-semibold">
                        {dateLabel(visit.business_date)}
                    </p>
                    <time
                        className="text-sm text-muted-foreground"
                        dateTime={visit.checked_in_at}
                    >
                        {timeLabel(visit.checked_in_at)} Manila time
                    </time>
                </li>
            ))}
        </ul>
    );
}
