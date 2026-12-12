import { Link } from '@inertiajs/react';
import {
    CatalogBadge,
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
    Pager,
} from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import { entryMessage, methodLabels } from '@/lib/entry';
import { timeLabel } from '@/lib/membership';
import { index } from '@/routes/admin/check-in';
import type { CheckInMethod } from '@/types/entry';
import type { PageResults } from '@/types/membership';

type Attempt = {
    id: number;
    decided_at: string;
    method: CheckInMethod;
    decision: 'granted' | 'denied' | 'duplicate';
    reason: string;
    member: { number: string; user: { name: string } } | null;
    administrator: { name: string };
};

export default function EntryDecisions({
    attempts,
}: {
    attempts: PageResults<Attempt>;
}) {
    return (
        <CatalogPage
            title="Entry decisions"
            description="Review authorized, denied and duplicate submissions separately from gym visits."
            action={
                <Button asChild variant="outline">
                    <Link href={index()}>Back to check-in</Link>
                </Button>
            }
        >
            <CatalogPanel>
                {attempts.data.length ? (
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <caption className="sr-only">
                                Audited entry decisions
                            </caption>
                            <thead className="border-b text-muted-foreground">
                                <tr>
                                    <th scope="col" className="p-3">
                                        Decision
                                    </th>
                                    <th scope="col" className="p-3">
                                        Member
                                    </th>
                                    <th scope="col" className="p-3">
                                        Time (Manila)
                                    </th>
                                    <th scope="col" className="p-3">
                                        Staff
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {attempts.data.map((attempt) => (
                                    <tr key={attempt.id}>
                                        <td className="min-w-44 p-3">
                                            <CatalogBadge
                                                positive={
                                                    attempt.decision ===
                                                    'granted'
                                                }
                                            >
                                                <span className="capitalize">
                                                    {attempt.decision}
                                                </span>
                                            </CatalogBadge>
                                            <p className="mt-1 text-xs text-muted-foreground">
                                                {entryMessage(attempt.reason)}
                                            </p>
                                        </td>
                                        <td className="p-3">
                                            {attempt.member?.user.name ??
                                                'Unknown member'}
                                            <p className="text-xs text-muted-foreground">
                                                {attempt.member?.number}
                                            </p>
                                        </td>
                                        <td className="p-3">
                                            {timeLabel(attempt.decided_at)}
                                            <p className="text-xs text-muted-foreground">
                                                {methodLabels[attempt.method]}
                                            </p>
                                        </td>
                                        <td className="p-3">
                                            {attempt.administrator.name}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                ) : (
                    <EmptyCatalog>
                        No entry decisions have been recorded.
                    </EmptyCatalog>
                )}
                <Pager page={attempts} />
            </CatalogPanel>
        </CatalogPage>
    );
}
