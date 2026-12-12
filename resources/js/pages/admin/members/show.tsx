import { Form, Link } from '@inertiajs/react';
import QrActions from '@/components/entry/qr-actions';
import ArchiveDialog from '@/components/membership/archive-dialog';
import {
    CatalogBadge,
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
    FieldInput,
} from '@/components/membership/catalog';
import TermHistory from '@/components/membership/term-history';
import { Button } from '@/components/ui/button';
import { membershipLabels, timeLabel } from '@/lib/membership';
import { show as reviewDetails } from '@/routes/admin/eligibility';
import { archive, update } from '@/routes/admin/members';
import { replace, revoke } from '@/routes/admin/members/qr';
import type {
    DirectoryMember,
    Eligibility,
    MembershipStatus,
    MembershipTerm,
    PageResults,
} from '@/types/membership';

export default function MemberDetails({
    member,
    membershipStatus,
    terms,
    reviews,
    qrActive,
    audit,
}: {
    member: Omit<DirectoryMember, 'membership_status'>;
    membershipStatus: MembershipStatus;
    terms: PageResults<MembershipTerm>;
    reviews: Eligibility[];
    qrActive: boolean;
    audit: {
        id: number;
        action: string;
        details: { reason?: string; previous?: string; name?: string };
        created_at: string;
        admin_name: string;
    }[];
}) {
    return (
        <CatalogPage
            title={member.user.name}
            description={member.number}
            action={
                !member.archived_at && (
                    <ArchiveDialog
                        title="Archive account"
                        description="This ends the member’s access. Their membership, purchase and review history will be retained."
                        form={archive.form(member.id)}
                        reason
                    />
                )
            }
        >
            <div className="grid min-w-0 gap-5 lg:grid-cols-2">
                <CatalogPanel title="Account information">
                    <dl className="grid gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt className="text-muted-foreground">Email</dt>
                            <dd className="mt-1 break-all">
                                {member.user.email}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">
                                Email verification
                            </dt>
                            <dd className="mt-1">
                                {member.user.email_verified_at
                                    ? 'Verified'
                                    : 'Pending verification'}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">
                                Registered
                            </dt>
                            <dd className="mt-1">
                                {timeLabel(member.user.created_at)}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">Account</dt>
                            <dd className="mt-1">
                                <CatalogBadge positive={!member.archived_at}>
                                    {member.archived_at ? 'Archived' : 'Active'}
                                </CatalogBadge>
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">
                                Membership
                            </dt>
                            <dd className="mt-1">
                                <CatalogBadge
                                    positive={membershipStatus === 'active'}
                                >
                                    {membershipLabels[membershipStatus]}
                                </CatalogBadge>
                            </dd>
                        </div>
                    </dl>
                    {!member.archived_at && (
                        <Form
                            {...update.form(member.id)}
                            className="mt-5 grid items-end gap-3 border-t pt-5 sm:grid-cols-[1fr_auto]"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <FieldInput
                                        id="member-name"
                                        name="name"
                                        label="Full name"
                                        defaultValue={member.user.name}
                                        required
                                        maxLength={255}
                                        error={errors.name}
                                    />
                                    <Button
                                        className="h-11"
                                        disabled={processing}
                                    >
                                        {processing ? 'Saving…' : 'Save name'}
                                    </Button>
                                </>
                            )}
                        </Form>
                    )}
                </CatalogPanel>
                <CatalogPanel title="Rate eligibility">
                    {reviews.length ? (
                        <ul className="divide-y">
                            {reviews.map((review) => (
                                <li
                                    className="flex flex-wrap items-center justify-between gap-2 py-3"
                                    key={review.id}
                                >
                                    <Link
                                        href={reviewDetails(review.id)}
                                        className="text-sm font-semibold underline-offset-4 hover:underline"
                                    >
                                        {review.category?.name}
                                    </Link>
                                    <CatalogBadge
                                        positive={review.status === 'approved'}
                                    >
                                        {review.status[0].toUpperCase() +
                                            review.status.slice(1)}
                                    </CatalogBadge>
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <EmptyCatalog>
                            This member has no rate eligibility requests.
                        </EmptyCatalog>
                    )}
                </CatalogPanel>
            </div>
            <CatalogPanel title="Membership QR">
                <p className="mb-4 text-sm text-muted-foreground">
                    {qrActive
                        ? 'This member has an active QR identifier.'
                        : 'This member has no active QR identifier.'}
                </p>
                <QrActions
                    replace={
                        !member.archived_at
                            ? replace.form(member.id)
                            : undefined
                    }
                    revoke={qrActive ? revoke.form(member.id) : undefined}
                />
            </CatalogPanel>
            <CatalogPanel title="Membership history">
                <TermHistory terms={terms} />
            </CatalogPanel>
            <CatalogPanel title="Account changes">
                {audit.length ? (
                    <ul className="divide-y">
                        {audit.map((event) => (
                            <li className="py-3 text-sm" key={event.id}>
                                <p className="font-medium">
                                    {event.action === 'archived'
                                        ? 'Account archived'
                                        : 'Name updated'}{' '}
                                    · {event.admin_name}
                                </p>
                                <p className="text-muted-foreground">
                                    {timeLabel(event.created_at)}
                                </p>
                                {event.details.reason && (
                                    <p className="mt-1 break-words">
                                        {event.details.reason}
                                    </p>
                                )}
                                {event.details.previous && (
                                    <p className="mt-1 break-words">
                                        {event.details.previous} →{' '}
                                        {event.details.name}
                                    </p>
                                )}
                            </li>
                        ))}
                    </ul>
                ) : (
                    <EmptyCatalog>
                        Administrative account changes will appear here.
                    </EmptyCatalog>
                )}
            </CatalogPanel>
        </CatalogPage>
    );
}
