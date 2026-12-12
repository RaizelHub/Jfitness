import { Link } from '@inertiajs/react';
import { EmptyCatalog } from '@/components/membership/catalog';
import { methodLabels } from '@/lib/entry';
import { dateLabel, timeLabel } from '@/lib/membership';
import { show } from '@/routes/admin/members';
import type { AdminVisit } from '@/types/entry';

export default function VisitTable({
    visits,
    empty,
}: {
    visits: AdminVisit[];
    empty: string;
}) {
    if (visits.length === 0) return <EmptyCatalog>{empty}</EmptyCatalog>;

    return (
        <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
                <caption className="sr-only">Authorized gym visits</caption>
                <thead className="border-b text-muted-foreground">
                    <tr>
                        <th scope="col" className="p-3">
                            Member
                        </th>
                        <th scope="col" className="p-3">
                            Check-in (Manila)
                        </th>
                        <th scope="col" className="p-3">
                            Method
                        </th>
                        <th scope="col" className="p-3">
                            Staff
                        </th>
                    </tr>
                </thead>
                <tbody className="divide-y">
                    {visits.map((visit) => (
                        <tr key={visit.id}>
                            <td className="p-3">
                                <Link
                                    href={show(visit.member.id)}
                                    className="font-semibold underline-offset-4 hover:underline"
                                >
                                    {visit.member.user.name}
                                </Link>
                                <p className="mt-1 font-mono text-xs text-muted-foreground">
                                    {visit.member.number}
                                </p>
                            </td>
                            <td className="p-3">
                                {timeLabel(visit.checked_in_at)}
                                <p className="mt-1 text-xs text-muted-foreground">
                                    {dateLabel(visit.business_date)}
                                </p>
                            </td>
                            <td className="p-3">
                                {methodLabels[visit.method]}
                            </td>
                            <td className="p-3">{visit.administrator.name}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
