import { Form, Link } from '@inertiajs/react';
import { Search } from 'lucide-react';
import {
    CatalogBadge,
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
    FieldInput,
    FieldSelect,
    Pager,
} from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import { membershipLabels } from '@/lib/membership';
import { index, show } from '@/routes/admin/members';
import type {
    Category,
    DirectoryMember,
    MembershipStatus,
    PageResults,
} from '@/types/membership';

export default function Directory({
    members,
    filters,
    categories,
}: {
    members: PageResults<DirectoryMember>;
    filters: {
        search?: string;
        status?: MembershipStatus;
        rate_category_id?: number;
        account?: string;
    };
    categories: Pick<Category, 'id' | 'name'>[];
}) {
    return (
        <CatalogPage
            title="Members"
            description="Search registered members and review account, membership and rate eligibility records."
        >
            <CatalogPanel>
                <Form
                    {...index.form()}
                    className="grid items-end gap-4 sm:grid-cols-2 lg:grid-cols-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <FieldInput
                                id="member-search"
                                name="search"
                                label="Search members"
                                type="search"
                                placeholder="Name, number or email"
                                defaultValue={filters.search ?? ''}
                                error={errors.search}
                            />
                            <FieldSelect
                                id="membership-filter"
                                name="status"
                                label="Membership"
                                defaultValue={filters.status ?? ''}
                            >
                                <option value="">Any status</option>
                                {Object.entries(membershipLabels).map(
                                    ([value, label]) => (
                                        <option key={value} value={value}>
                                            {label}
                                        </option>
                                    ),
                                )}
                            </FieldSelect>
                            <FieldSelect
                                id="rate-filter"
                                name="rate_category_id"
                                label="Approved rate"
                                defaultValue={filters.rate_category_id ?? ''}
                            >
                                <option value="">Any category</option>
                                {categories.map((category) => (
                                    <option
                                        key={category.id}
                                        value={category.id}
                                    >
                                        {category.name}
                                    </option>
                                ))}
                            </FieldSelect>
                            <FieldSelect
                                id="account-filter"
                                name="account"
                                label="Account"
                                defaultValue={filters.account ?? ''}
                            >
                                <option value="">Any account</option>
                                <option value="active">Active</option>
                                <option value="archived">Archived</option>
                            </FieldSelect>
                            <Button disabled={processing} className="h-11">
                                <Search aria-hidden />
                                {processing ? 'Searching…' : 'Apply filters'}
                            </Button>
                        </>
                    )}
                </Form>
            </CatalogPanel>
            <CatalogPanel>
                <div className="mb-4 flex items-center justify-between gap-3">
                    <h2 className="font-semibold">Member directory</h2>
                    <span className="text-sm text-muted-foreground tabular-nums">
                        {members.total}{' '}
                        {members.total === 1 ? 'member' : 'members'}
                    </span>
                </div>
                {members.data.length ? (
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <caption className="sr-only">
                                Registered member accounts
                            </caption>
                            <thead className="border-b text-muted-foreground">
                                <tr>
                                    <th scope="col" className="p-3">
                                        Member
                                    </th>
                                    <th scope="col" className="p-3">
                                        Email
                                    </th>
                                    <th scope="col" className="p-3">
                                        Membership
                                    </th>
                                    <th scope="col" className="p-3">
                                        Account
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {members.data.map((member) => (
                                    <tr key={member.id}>
                                        <td className="p-3">
                                            <Link
                                                className="font-semibold underline-offset-4 hover:underline"
                                                href={show(member.id)}
                                            >
                                                {member.user.name}
                                            </Link>
                                            <p className="mt-1 font-mono text-xs text-muted-foreground">
                                                {member.number}
                                            </p>
                                        </td>
                                        <td className="max-w-60 p-3 break-all">
                                            {member.user.email}
                                        </td>
                                        <td className="p-3">
                                            <CatalogBadge
                                                positive={
                                                    member.membership_status ===
                                                    'active'
                                                }
                                            >
                                                {
                                                    membershipLabels[
                                                        member.membership_status
                                                    ]
                                                }
                                            </CatalogBadge>
                                        </td>
                                        <td className="p-3">
                                            <CatalogBadge
                                                positive={!member.archived_at}
                                            >
                                                {member.archived_at
                                                    ? 'Archived'
                                                    : 'Active'}
                                            </CatalogBadge>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                ) : (
                    <EmptyCatalog>
                        No registered members match these filters.
                    </EmptyCatalog>
                )}
                <Pager page={members} />
            </CatalogPanel>
        </CatalogPage>
    );
}
