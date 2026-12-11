import { EmptyCatalog, Pager } from '@/components/membership/catalog';
import { pesos, timeLabel } from '@/lib/membership';
import type { MembershipTerm, PageResults } from '@/types/membership';

export default function TermHistory({
    terms,
}: {
    terms: PageResults<MembershipTerm>;
}) {
    return (
        <>
            {terms.data.length === 0 ? (
                <EmptyCatalog>
                    No membership terms have been recorded.
                </EmptyCatalog>
            ) : (
                <ul className="divide-y">
                    {terms.data.map((term) => (
                        <li
                            key={term.id}
                            className="flex flex-wrap justify-between gap-2 py-4"
                        >
                            <div className="min-w-0">
                                <p className="font-medium break-words">
                                    {term.snapshot.offering?.name ??
                                        'Membership term'}
                                </p>
                                <p className="mt-1 text-sm leading-relaxed text-muted-foreground">
                                    {timeLabel(term.starts_at)} to{' '}
                                    {timeLabel(term.expires_at)} Manila time
                                </p>
                            </div>
                            {typeof term.snapshot.total_cents === 'number' && (
                                <p className="text-sm font-medium tabular-nums">
                                    {pesos(term.snapshot.total_cents)}
                                </p>
                            )}
                        </li>
                    ))}
                </ul>
            )}
            <Pager page={terms} />
        </>
    );
}
