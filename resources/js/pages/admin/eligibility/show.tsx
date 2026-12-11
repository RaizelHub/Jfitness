import { Form, Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import {
    CatalogBadge,
    CatalogPage,
    CatalogPanel,
    FieldSelect,
    FieldText,
} from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import { timeLabel } from '@/lib/membership';
import { update } from '@/routes/admin/eligibility';
import { show } from '@/routes/admin/members';
import type {
    Category,
    DirectoryMember,
    Eligibility,
} from '@/types/membership';

export default function Review({
    review,
}: {
    review: Eligibility & {
        member: Pick<DirectoryMember, 'id' | 'number' | 'archived_at'> & {
            user: { name: string };
        };
        category: Category;
    };
}) {
    return (
        <CatalogPage title="Rate eligibility review">
            <CatalogPanel title={review.category.name} className="max-w-2xl">
                <p className="text-sm">
                    <Link
                        href={show(review.member.id)}
                        className="font-semibold underline-offset-4 hover:underline"
                    >
                        {review.member.user.name}
                    </Link>{' '}
                    · {review.member.number}
                </p>
                <div className="mt-3">
                    <CatalogBadge positive={review.status === 'approved'}>
                        <span className="capitalize">{review.status}</span>
                    </CatalogBadge>
                </div>
                {review.reviewed_at && (
                    <p className="mt-3 text-sm text-muted-foreground">
                        Reviewed by {review.reviewer?.name} ·{' '}
                        {timeLabel(review.reviewed_at)}
                    </p>
                )}
                {review.rejection_reason && (
                    <p className="mt-3 text-sm break-words">
                        {review.rejection_reason}
                    </p>
                )}
                {review.status === 'approved' &&
                    review.identification_checked && (
                        <p className="mt-3 text-sm text-muted-foreground">
                            Supporting identification was reviewed.
                        </p>
                    )}
                {review.status === 'pending' && !review.member.archived_at && (
                    <Form
                        {...update.form(review.id)}
                        className="mt-5 space-y-4 border-t pt-5"
                        disableWhileProcessing
                    >
                        {({ errors, processing }) => (
                            <>
                                <FieldSelect
                                    id="eligibility-decision"
                                    name="decision"
                                    label="Decision"
                                    defaultValue=""
                                    required
                                    error={errors.decision}
                                >
                                    <option value="" disabled>
                                        Select a decision
                                    </option>
                                    <option
                                        value="approved"
                                        disabled={!review.category.active}
                                    >
                                        Approve
                                    </option>
                                    <option value="rejected">Reject</option>
                                </FieldSelect>
                                {review.category.requires_identification && (
                                    <>
                                        <label className="flex min-h-11 items-center gap-3 text-sm">
                                            <input
                                                type="checkbox"
                                                name="identification_checked"
                                                value="1"
                                                className="size-5 accent-primary"
                                            />{' '}
                                            I reviewed the required
                                            identification.
                                        </label>
                                        <InputError
                                            message={
                                                errors.identification_checked
                                            }
                                        />
                                    </>
                                )}
                                {!review.category.active && (
                                    <p className="text-sm text-muted-foreground">
                                        Activate the category before approving
                                        this request.
                                    </p>
                                )}
                                <FieldText
                                    id="eligibility-reason"
                                    name="reason"
                                    label="Reason (required when rejecting)"
                                    maxLength={500}
                                    error={errors.reason}
                                />
                                <Button disabled={processing}>
                                    {processing
                                        ? 'Recording…'
                                        : 'Record decision'}
                                </Button>
                            </>
                        )}
                    </Form>
                )}
                {review.status === 'pending' && review.member.archived_at && (
                    <p className="mt-4 text-sm text-muted-foreground">
                        This member account is archived.
                    </p>
                )}
            </CatalogPanel>
        </CatalogPage>
    );
}
