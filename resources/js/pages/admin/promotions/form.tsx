import { Form, Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import {
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
    FieldInput,
    FieldSelect,
    FieldText,
} from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import { amountInput, offeringType } from '@/lib/membership';
import { index, store, update } from '@/routes/admin/promotions';
import type { Category, Offering, SchedulePromotion } from '@/types/membership';

export default function PromotionForm({
    promotion,
    offerings,
    categories,
}: {
    promotion: SchedulePromotion | null;
    offerings: Pick<Offering, 'id' | 'name' | 'type' | 'archived_at'>[];
    categories: Pick<Category, 'id' | 'name' | 'active'>[];
}) {
    return (
        <CatalogPage title={promotion ? 'Edit promotion' : 'New promotion'}>
            <CatalogPanel className="max-w-3xl">
                <Form
                    {...(promotion ? update.form(promotion.id) : store.form())}
                    className="space-y-5"
                    disableWhileProcessing
                >
                    {({ errors, processing }) => (
                        <>
                            <FieldInput
                                id="promotion-name"
                                name="name"
                                label="Promotion name"
                                required
                                maxLength={120}
                                defaultValue={promotion?.name}
                                error={errors.name}
                            />
                            <FieldText
                                id="promotion-description"
                                name="description"
                                label="Description"
                                maxLength={3000}
                                defaultValue={promotion?.description ?? ''}
                                error={errors.description}
                            />
                            <div className="grid gap-4 sm:grid-cols-2">
                                <FieldSelect
                                    id="discount-type"
                                    name="discount_type"
                                    label="Discount type"
                                    defaultValue={
                                        promotion?.discount_type ?? 'fixed'
                                    }
                                    error={errors.discount_type}
                                >
                                    <option value="fixed">
                                        Fixed amount in PHP
                                    </option>
                                    <option value="percentage">
                                        Percentage
                                    </option>
                                </FieldSelect>
                                <FieldInput
                                    id="discount-amount"
                                    name="amount"
                                    label="Discount value"
                                    inputMode="decimal"
                                    required
                                    defaultValue={
                                        promotion
                                            ? amountInput(
                                                  promotion.discount_value,
                                              )
                                            : ''
                                    }
                                    error={errors.amount}
                                />
                                <FieldInput
                                    id="promotion-start"
                                    name="starts_on"
                                    label="Starts (Manila)"
                                    type="date"
                                    required
                                    defaultValue={promotion?.starts_on}
                                    error={errors.starts_on}
                                />
                                <FieldInput
                                    id="promotion-end"
                                    name="ends_on"
                                    label="Ends (Manila)"
                                    type="date"
                                    required
                                    defaultValue={promotion?.ends_on}
                                    error={errors.ends_on}
                                />
                                <FieldSelect
                                    id="promotion-active"
                                    name="active"
                                    label="Availability"
                                    defaultValue={promotion?.active ? '1' : '0'}
                                    error={errors.active}
                                >
                                    <option value="0">Disabled</option>
                                    <option value="1">Enabled</option>
                                </FieldSelect>
                                <FieldSelect
                                    id="promotion-eligibility"
                                    name="rate_category_id"
                                    label="Required approved category"
                                    defaultValue={
                                        promotion?.rate_category_id ?? ''
                                    }
                                    error={errors.rate_category_id}
                                >
                                    <option value="">
                                        No category required
                                    </option>
                                    {categories.map((category) => (
                                        <option
                                            key={category.id}
                                            value={category.id}
                                        >
                                            {category.name}
                                            {!category.active && ' (inactive)'}
                                        </option>
                                    ))}
                                </FieldSelect>
                            </div>
                            <fieldset className="border-t pt-5">
                                <legend className="px-1 text-sm font-semibold">
                                    Applicable offerings
                                </legend>
                                {offerings.length ? (
                                    <div className="mt-2 max-h-64 space-y-1 overflow-y-auto">
                                        {offerings.map((offering) => (
                                            <label
                                                key={offering.id}
                                                className="flex min-h-11 items-center gap-3 rounded-md px-2 text-sm hover:bg-muted"
                                            >
                                                <input
                                                    type="checkbox"
                                                    className="size-5 shrink-0 accent-primary"
                                                    name="offering_ids[]"
                                                    value={offering.id}
                                                    defaultChecked={promotion?.offerings?.some(
                                                        (item) =>
                                                            item.id ===
                                                            offering.id,
                                                    )}
                                                />
                                                <span className="break-words">
                                                    {offering.name} ·{' '}
                                                    {offeringType(
                                                        offering.type,
                                                    )}
                                                    {offering.archived_at &&
                                                        ' (archived)'}
                                                </span>
                                            </label>
                                        ))}
                                    </div>
                                ) : (
                                    <EmptyCatalog>
                                        Create an offering before configuring a
                                        promotion.
                                    </EmptyCatalog>
                                )}
                                <InputError
                                    message={
                                        errors.offering_ids ??
                                        Object.entries(errors).find(([field]) =>
                                            field.startsWith('offering_ids.'),
                                        )?.[1]
                                    }
                                />
                            </fieldset>
                            <div className="flex flex-wrap gap-2 border-t pt-4">
                                <Button
                                    disabled={
                                        processing || offerings.length === 0
                                    }
                                >
                                    {processing ? 'Saving…' : 'Save promotion'}
                                </Button>
                                <Button asChild variant="outline">
                                    <Link href={index()}>Cancel</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </CatalogPanel>
        </CatalogPage>
    );
}
