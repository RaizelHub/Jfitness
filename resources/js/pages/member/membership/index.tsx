import { Form, Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import InputError from '@/components/input-error';
import {
    CatalogBadge,
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
    Pager,
} from '@/components/membership/catalog';
import TermHistory from '@/components/membership/term-history';
import { Button } from '@/components/ui/button';
import {
    dateLabel,
    durationLabel,
    membershipLabels,
    pesos,
    promotionLabel,
    timeLabel,
} from '@/lib/membership';
import { cn } from '@/lib/utils';
import { eligibility, index, offering } from '@/routes/member/membership';
import { create as paymentOptions } from '@/routes/member/payments';
import type {
    Category,
    Eligibility,
    MembershipStatus,
    MembershipTerm,
    Offering,
    PageResults,
    PendingPurchase,
    SchedulePromotion,
} from '@/types/membership';

const tabs = [
    { id: 'overview', label: 'Overview' },
    { id: 'plans', label: 'Plans' },
    { id: 'passes', label: 'Day passes' },
    { id: 'promotions', label: 'Promotions' },
    { id: 'rates', label: 'Rate eligibility' },
    { id: 'history', label: 'History' },
] as const;

type MembershipView = {
    memberNumber: string;
} & (
    | {
          tab: 'overview';
          membershipStatus: MembershipStatus;
          currentTerm: MembershipTerm | null;
          activePasses: MembershipTerm[];
          purchases: PageResults<PendingPurchase>;
      }
    | { tab: 'plans' | 'passes'; offerings: PageResults<Offering> }
    | { tab: 'promotions'; promotions: PageResults<SchedulePromotion> }
    | { tab: 'rates'; categories: Category[]; reviews: Eligibility[] }
    | { tab: 'history'; terms: PageResults<MembershipTerm> }
);

export default function Membership(props: MembershipView) {
    return (
        <CatalogPage title="Membership" description={props.memberNumber}>
            <nav
                aria-label="Membership sections"
                className="flex flex-wrap gap-1.5"
            >
                {tabs.map(({ id, label }) => (
                    <Link
                        href={index({
                            query: { tab: id === 'overview' ? undefined : id },
                        })}
                        key={id}
                        aria-current={props.tab === id ? 'page' : undefined}
                        className={cn(
                            'inline-flex min-h-11 items-center rounded-md px-3 text-sm font-medium hover:bg-muted',
                            props.tab === id &&
                                'bg-accent text-accent-foreground',
                        )}
                    >
                        {label}
                    </Link>
                ))}
            </nav>
            {props.tab === 'overview' && <Overview {...props} />}
            {(props.tab === 'plans' || props.tab === 'passes') && (
                <Offerings
                    page={props.offerings}
                    passes={props.tab === 'passes'}
                />
            )}
            {props.tab === 'promotions' && (
                <Promotions page={props.promotions} />
            )}
            {props.tab === 'rates' && (
                <EligibilityList
                    categories={props.categories}
                    reviews={props.reviews}
                />
            )}
            {props.tab === 'history' && (
                <CatalogPanel title="Membership history">
                    <TermHistory terms={props.terms} />
                </CatalogPanel>
            )}
        </CatalogPage>
    );
}

function Overview({
    membershipStatus,
    currentTerm,
    activePasses,
    purchases,
}: Extract<MembershipView, { tab: 'overview' }>) {
    return (
        <>
            <section
                className="rounded-lg border border-panel-border bg-panel p-5 text-panel-foreground sm:p-6"
                aria-labelledby="validity-title"
            >
                <p className="text-sm text-panel-muted">Membership status</p>
                <h2
                    id="validity-title"
                    className="mt-1 text-2xl font-semibold tracking-tight"
                >
                    {membershipLabels[membershipStatus]}
                </h2>
                {currentTerm ? (
                    <div className="mt-4 border-t border-panel-border pt-4 text-sm leading-relaxed text-panel-muted">
                        <p className="font-medium break-words text-panel-foreground">
                            {currentTerm.snapshot.offering?.name ??
                                'Membership term'}
                        </p>
                        <p>
                            {timeLabel(currentTerm.starts_at)} to{' '}
                            {timeLabel(currentTerm.expires_at)} Manila time
                        </p>
                    </div>
                ) : (
                    <p className="mt-3 text-sm text-panel-muted">
                        Browse available plans to request a membership.
                    </p>
                )}
                <Button
                    asChild
                    className="mt-5 h-11 bg-brand text-brand-foreground hover:bg-brand/90"
                >
                    <Link href={index({ query: { tab: 'plans' } })}>
                        Browse plans <ArrowRight aria-hidden />
                    </Link>
                </Button>
            </section>
            {activePasses.length > 0 && (
                <CatalogPanel title="Active day passes">
                    <ul className="divide-y">
                        {activePasses.map((pass) => (
                            <li key={pass.id} className="py-3">
                                <p className="font-semibold break-words">
                                    {pass.snapshot.offering?.name ?? 'Day pass'}
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    Valid until {timeLabel(pass.expires_at)}{' '}
                                    Manila time
                                </p>
                            </li>
                        ))}
                    </ul>
                </CatalogPanel>
            )}
            <CatalogPanel title="Purchase requests">
                {purchases.data.length ? (
                    <ul className="divide-y">
                        {purchases.data.map((purchase) => (
                            <li
                                key={purchase.id}
                                className="flex flex-wrap items-start justify-between gap-3 py-4"
                            >
                                <div className="min-w-0">
                                    <p className="font-semibold break-words">
                                        {purchase.snapshot.offering.name}
                                    </p>
                                    <p className="text-sm leading-relaxed text-muted-foreground">
                                        {purchase.purpose === 'renewal'
                                            ? 'Renewal'
                                            : 'Purchase'}{' '}
                                        · {purchase.snapshot.price_label}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {timeLabel(purchase.created_at)}
                                    </p>
                                </div>
                                <div className="flex flex-wrap items-center gap-2 text-sm">
                                    <span className="font-semibold tabular-nums">
                                        {pesos(purchase.total_cents)}
                                    </span>
                                    {purchase.status === 'paid' ? (
                                        <CatalogBadge positive>
                                            Paid
                                        </CatalogBadge>
                                    ) : (
                                        <>
                                            <CatalogBadge>
                                                Pending payment
                                            </CatalogBadge>
                                            <Button
                                                asChild
                                                variant="outline"
                                                className="h-11"
                                            >
                                                <Link
                                                    href={paymentOptions(
                                                        purchase.id,
                                                    )}
                                                >
                                                    Payment options
                                                </Link>
                                            </Button>
                                        </>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <EmptyCatalog>You have no purchase requests.</EmptyCatalog>
                )}
                <Pager page={purchases} />
            </CatalogPanel>
        </>
    );
}

function Offerings({
    page,
    passes,
}: {
    page: PageResults<Offering>;
    passes: boolean;
}) {
    return (
        <CatalogPanel
            title={
                passes ? 'Available day passes' : 'Available membership plans'
            }
        >
            {page.data.length ? (
                <ul className="divide-y">
                    {page.data.map((item) => (
                        <li key={item.id} className="py-4 first:pt-0 last:pb-0">
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div className="min-w-0">
                                    <Link
                                        className="text-lg font-semibold break-words underline-offset-4 hover:underline"
                                        href={offering(item.id)}
                                    >
                                        {item.name}
                                    </Link>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        {durationLabel(item)}
                                    </p>
                                </div>
                                <div>
                                    <p className="font-semibold tabular-nums">
                                        {pesos(item.base_price_cents)}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        Base price
                                    </p>
                                </div>
                            </div>
                            {item.benefits && (
                                <p className="mt-3 text-sm leading-relaxed break-words whitespace-pre-line text-muted-foreground">
                                    {item.benefits}
                                </p>
                            )}
                            <p className="mt-2 text-sm leading-relaxed break-words whitespace-pre-line">
                                {item.entry_privileges}
                            </p>
                            <Button
                                variant="ghost"
                                asChild
                                className="mt-2 h-11 px-0 hover:bg-transparent hover:underline"
                            >
                                <Link href={offering(item.id)}>
                                    View details and prices{' '}
                                    <ArrowRight aria-hidden />
                                </Link>
                            </Button>
                        </li>
                    ))}
                </ul>
            ) : (
                <EmptyCatalog>
                    {passes
                        ? 'No day passes are available right now.'
                        : 'No membership plans are available right now.'}
                </EmptyCatalog>
            )}
            <Pager page={page} />
        </CatalogPanel>
    );
}

function Promotions({ page }: { page: PageResults<SchedulePromotion> }) {
    return (
        <CatalogPanel title="Available promotions">
            {page.data.length ? (
                <ul className="divide-y">
                    {page.data.map((promotion) => (
                        <li
                            key={promotion.id}
                            className="space-y-2 py-4 first:pt-0 last:pb-0"
                        >
                            <div className="flex flex-wrap items-start justify-between gap-2">
                                <h3 className="font-semibold break-words">
                                    {promotion.name}
                                </h3>
                                <CatalogBadge positive>
                                    {promotionLabel(promotion)}
                                </CatalogBadge>
                            </div>
                            {promotion.description && (
                                <p className="text-sm break-words whitespace-pre-line">
                                    {promotion.description}
                                </p>
                            )}
                            <p className="text-sm text-muted-foreground">
                                Available through {dateLabel(promotion.ends_on)}{' '}
                                (Manila).
                            </p>
                            <div className="flex flex-wrap gap-2">
                                {promotion.offerings?.map((item) => (
                                    <Button
                                        key={item.id}
                                        variant="outline"
                                        className="h-auto min-h-11 max-w-full whitespace-normal"
                                        asChild
                                    >
                                        <Link href={offering(item.id)}>
                                            <span className="break-words">
                                                {item.name}
                                            </span>
                                            <ArrowRight aria-hidden />
                                        </Link>
                                    </Button>
                                ))}
                            </div>
                        </li>
                    ))}
                </ul>
            ) : (
                <EmptyCatalog>
                    There are no promotions available for your account right
                    now.
                </EmptyCatalog>
            )}
            <Pager page={page} />
        </CatalogPanel>
    );
}

function EligibilityList({
    categories,
    reviews,
}: {
    categories: Category[];
    reviews: Eligibility[];
}) {
    const byCategory = new Map(
        reviews.map((review) => [review.rate_category_id, review]),
    );

    return (
        <CatalogPanel title="Rate eligibility">
            <p className="mb-3 text-sm leading-relaxed text-muted-foreground">
                Request a review to access a category price when it is offered.
            </p>
            {categories.length ? (
                <ul className="divide-y">
                    {categories.map((category) => {
                        const review = byCategory.get(category.id);

                        return (
                            <li key={category.id} className="space-y-3 py-4">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <h3 className="font-semibold break-words">
                                        {category.name}
                                    </h3>
                                    {review && (
                                        <CatalogBadge
                                            positive={
                                                review.status === 'approved' &&
                                                category.active
                                            }
                                        >
                                            <span className="capitalize">
                                                {review.status}
                                            </span>
                                        </CatalogBadge>
                                    )}
                                </div>
                                {category.description && (
                                    <p className="text-sm leading-relaxed break-words whitespace-pre-line">
                                        {category.description}
                                    </p>
                                )}
                                {!category.active && (
                                    <p className="text-sm text-muted-foreground">
                                        This category is currently inactive.
                                    </p>
                                )}
                                {category.active &&
                                    category.requires_identification && (
                                        <p className="text-sm text-muted-foreground">
                                            Show supporting identification to
                                            gym staff for review.
                                        </p>
                                    )}
                                {review?.rejection_reason && (
                                    <p className="text-sm break-words">
                                        Review reason: {review.rejection_reason}
                                    </p>
                                )}
                                {category.active &&
                                    (!review ||
                                        review.status === 'rejected') && (
                                        <Form
                                            {...eligibility.form(category.id)}
                                        >
                                            {({ processing, errors }) => (
                                                <>
                                                    <Button
                                                        variant="outline"
                                                        className="h-11"
                                                        disabled={processing}
                                                    >
                                                        {processing
                                                            ? 'Submitting…'
                                                            : review
                                                              ? 'Request another review'
                                                              : 'Request review'}
                                                    </Button>
                                                    <InputError
                                                        message={
                                                            errors.eligibility
                                                        }
                                                    />
                                                </>
                                            )}
                                        </Form>
                                    )}
                            </li>
                        );
                    })}
                </ul>
            ) : (
                <EmptyCatalog>
                    No rate categories are currently offered.
                </EmptyCatalog>
            )}
        </CatalogPanel>
    );
}
