import { Link } from '@inertiajs/react';
import {
    CatalogBadge,
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
    Pager,
} from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import { index, show } from '@/routes/admin/eligibility';
import type { Eligibility, PageResults } from '@/types/membership';

export default function EligibilityQueue({
    reviews,
    status,
}: {
    reviews: PageResults<Eligibility>;
    status: string;
}) {
    return (
        <CatalogPage
            title="Eligibility reviews"
            description="Review requests for configurable member rates."
        >
            <nav aria-label="Review status" className="flex flex-wrap gap-2">
                {['pending', 'approved', 'rejected', 'all'].map((value) => (
                    <Button
                        variant={value === status ? 'secondary' : 'outline'}
                        asChild
                        key={value}
                    >
                        <Link
                            href={index({ query: { status: value } })}
                            aria-current={status === value ? 'page' : undefined}
                            className="capitalize"
                        >
                            {value}
                        </Link>
                    </Button>
                ))}
            </nav>
            <CatalogPanel>
                {reviews.data.length ? (
                    <ul className="divide-y">
                        {reviews.data.map((review) => (
                            <li
                                className="flex flex-wrap items-center justify-between gap-3 py-4"
                                key={review.id}
                            >
                                <div className="min-w-0">
                                    <Link
                                        href={show(review.id)}
                                        className="font-semibold break-words underline-offset-4 hover:underline"
                                    >
                                        {review.member?.user.name}
                                    </Link>
                                    <p className="mt-1 text-sm break-words text-muted-foreground">
                                        {review.member?.number} ·{' '}
                                        {review.category?.name}
                                    </p>
                                </div>
                                <CatalogBadge
                                    positive={review.status === 'approved'}
                                >
                                    <span className="capitalize">
                                        {review.status}
                                    </span>
                                </CatalogBadge>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <EmptyCatalog>
                        No eligibility requests match this status.
                    </EmptyCatalog>
                )}
                <Pager page={reviews} />
            </CatalogPanel>
        </CatalogPage>
    );
}
