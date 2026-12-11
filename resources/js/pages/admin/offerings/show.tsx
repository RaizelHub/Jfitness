import { Form, Link } from '@inertiajs/react';
import ArchiveDialog from '@/components/membership/archive-dialog';
import {
    CatalogBadge,
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
    FieldInput,
    FieldSelect,
} from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import {
    dateLabel,
    durationLabel,
    offeringStatus,
    offeringType,
    pesos,
} from '@/lib/membership';
import { archive, edit } from '@/routes/admin/offerings';
import { remove, save } from '@/routes/admin/offerings/rates';
import type { Category, Offering } from '@/types/membership';

export default function OfferingDetails({
    offering,
    categories,
}: {
    offering: Offering & {
        rates: {
            id: number;
            price_cents: number;
            category: Pick<Category, 'id' | 'name' | 'active'>;
        }[];
    };
    categories: Pick<Category, 'id' | 'name'>[];
}) {
    return (
        <CatalogPage
            title={offering.name}
            description={offeringType(offering.type)}
            action={
                !offering.archived_at && (
                    <div className="flex flex-wrap gap-2">
                        <Button asChild>
                            <Link href={edit(offering.id)}>Edit offering</Link>
                        </Button>
                        <ArchiveDialog
                            title="Archive offering"
                            description="Members will no longer be able to request this offering. Previous requests and membership terms will be retained."
                            form={archive.form(offering.id)}
                        />
                    </div>
                )
            }
        >
            <CatalogPanel title="Offering details">
                <div className="flex flex-wrap items-center gap-3">
                    <span className="text-2xl font-semibold tabular-nums">
                        {pesos(offering.base_price_cents)}
                    </span>
                    <CatalogBadge>{durationLabel(offering)}</CatalogBadge>
                    <CatalogBadge positive={offering.published}>
                        {offeringStatus(offering)}
                    </CatalogBadge>
                </div>
                <p className="mt-3 text-sm text-muted-foreground">
                    Availability:{' '}
                    {offering.available_from
                        ? dateLabel(offering.available_from)
                        : 'Open start'}{' '}
                    to{' '}
                    {offering.available_until
                        ? dateLabel(offering.available_until)
                        : 'Open end'}{' '}
                    (Manila dates)
                </p>
                {offering.description && (
                    <p className="mt-4 text-sm whitespace-pre-line">
                        {offering.description}
                    </p>
                )}
                <dl className="mt-4 grid gap-4 border-t pt-4 text-sm sm:grid-cols-2">
                    {offering.benefits && (
                        <div>
                            <dt className="font-semibold">Benefits</dt>
                            <dd className="mt-1 whitespace-pre-line text-muted-foreground">
                                {offering.benefits}
                            </dd>
                        </div>
                    )}
                    <div>
                        <dt className="font-semibold">Entry privileges</dt>
                        <dd className="mt-1 whitespace-pre-line text-muted-foreground">
                            {offering.entry_privileges}
                        </dd>
                    </div>
                </dl>
            </CatalogPanel>
            <CatalogPanel title="Category prices">
                {offering.rates.length ? (
                    <ul className="divide-y">
                        {offering.rates.map((rate) => (
                            <li
                                key={rate.id}
                                className="flex flex-wrap items-center justify-between gap-3 py-3"
                            >
                                <div>
                                    <p className="font-medium">
                                        {rate.category.name}
                                        {!rate.category.active && ' (inactive)'}
                                    </p>
                                    <p className="text-sm text-muted-foreground tabular-nums">
                                        {pesos(rate.price_cents)}
                                    </p>
                                </div>
                                {!offering.archived_at && (
                                    <Form
                                        {...remove.form([
                                            offering.id,
                                            rate.category.id,
                                        ])}
                                    >
                                        {({ processing }) => (
                                            <Button
                                                variant="ghost"
                                                disabled={processing}
                                                aria-label={
                                                    'Remove ' +
                                                    rate.category.name +
                                                    ' rate'
                                                }
                                            >
                                                Remove
                                            </Button>
                                        )}
                                    </Form>
                                )}
                            </li>
                        ))}
                    </ul>
                ) : (
                    <EmptyCatalog>
                        This offering has no separate category prices.
                    </EmptyCatalog>
                )}
                {!offering.archived_at && categories.length > 0 && (
                    <Form
                        {...save.form(offering.id)}
                        className="mt-5 grid items-end gap-3 border-t pt-5 sm:grid-cols-[1fr_1fr_auto]"
                    >
                        {({ errors, processing }) => (
                            <>
                                <FieldSelect
                                    id="category-price"
                                    name="rate_category_id"
                                    label="Rate category"
                                    required
                                    defaultValue=""
                                    error={errors.rate_category_id}
                                >
                                    <option value="" disabled>
                                        Select an active category
                                    </option>
                                    {categories.map((category) => (
                                        <option
                                            key={category.id}
                                            value={category.id}
                                        >
                                            {category.name}
                                        </option>
                                    ))}
                                </FieldSelect>
                                <FieldInput
                                    id="category-price-value"
                                    name="price"
                                    label="Category price (PHP)"
                                    inputMode="decimal"
                                    required
                                    error={errors.price}
                                />
                                <Button disabled={processing} className="h-11">
                                    {processing ? 'Saving…' : 'Save price'}
                                </Button>
                            </>
                        )}
                    </Form>
                )}
                {!offering.archived_at && categories.length === 0 && (
                    <p className="mt-4 text-sm text-muted-foreground">
                        Add an active rate category to set a category price.
                    </p>
                )}
            </CatalogPanel>
        </CatalogPage>
    );
}
