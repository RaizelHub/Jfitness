import { Form, Link } from '@inertiajs/react';
import {
    CatalogPage,
    CatalogPanel,
    FieldInput,
    FieldSelect,
    FieldText,
} from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import { amountInput } from '@/lib/membership';
import { index, show, store, update } from '@/routes/admin/offerings';
import type { Offering } from '@/types/membership';

export default function OfferingForm({
    offering,
}: {
    offering: Offering | null;
}) {
    return (
        <CatalogPage title={offering ? 'Edit offering' : 'New offering'}>
            <CatalogPanel className="max-w-3xl">
                <Form
                    {...(offering ? update.form(offering.id) : store.form())}
                    className="space-y-5"
                    disableWhileProcessing
                >
                    {({ errors, processing }) => (
                        <>
                            {offering && (
                                <input
                                    type="hidden"
                                    name="type"
                                    value={offering.type}
                                />
                            )}
                            <div className="grid gap-4 sm:grid-cols-2">
                                <FieldInput
                                    id="offering-name"
                                    name="name"
                                    label="Offering name"
                                    defaultValue={offering?.name}
                                    required
                                    maxLength={120}
                                    error={errors.name}
                                />
                                {offering ? (
                                    <FieldSelect
                                        id="offering-type"
                                        label="Offering type"
                                        defaultValue={offering.type}
                                        disabled
                                    >
                                        <option value="membership">
                                            Membership plan
                                        </option>
                                        <option value="day_pass">
                                            Day pass
                                        </option>
                                    </FieldSelect>
                                ) : (
                                    <FieldSelect
                                        id="offering-type"
                                        name="type"
                                        label="Offering type"
                                        error={errors.type}
                                    >
                                        <option value="membership">
                                            Membership plan
                                        </option>
                                        <option value="day_pass">
                                            Day pass
                                        </option>
                                    </FieldSelect>
                                )}
                                <FieldInput
                                    id="base-price"
                                    name="price"
                                    label="Base price (PHP)"
                                    inputMode="decimal"
                                    defaultValue={
                                        offering
                                            ? amountInput(
                                                  offering.base_price_cents,
                                              )
                                            : ''
                                    }
                                    required
                                    error={errors.price}
                                />
                                <FieldSelect
                                    id="publication"
                                    name="published"
                                    label="Publication"
                                    defaultValue={
                                        offering?.published ? '1' : '0'
                                    }
                                    error={errors.published}
                                >
                                    <option value="0">Unpublished</option>
                                    <option value="1">Published</option>
                                </FieldSelect>
                                <FieldInput
                                    id="duration"
                                    name="duration"
                                    type="number"
                                    label="Validity duration"
                                    min="1"
                                    max="65535"
                                    defaultValue={offering?.duration}
                                    required
                                    error={errors.duration}
                                />
                                <FieldSelect
                                    id="duration-unit"
                                    name="duration_unit"
                                    label="Duration unit"
                                    defaultValue={
                                        offering?.duration_unit ?? 'days'
                                    }
                                    error={errors.duration_unit}
                                >
                                    <option value="hours">Hours</option>
                                    <option value="days">Days</option>
                                    <option value="weeks">Weeks</option>
                                    <option value="months">Months</option>
                                </FieldSelect>
                                <FieldInput
                                    id="available-from"
                                    name="available_from"
                                    type="date"
                                    label="Available from (Manila)"
                                    defaultValue={
                                        offering?.available_from ?? ''
                                    }
                                    error={errors.available_from}
                                />
                                <FieldInput
                                    id="available-until"
                                    name="available_until"
                                    type="date"
                                    label="Available through (Manila)"
                                    defaultValue={
                                        offering?.available_until ?? ''
                                    }
                                    error={errors.available_until}
                                />
                            </div>
                            <FieldText
                                id="description"
                                name="description"
                                label="Description"
                                defaultValue={offering?.description ?? ''}
                                maxLength={3000}
                                error={errors.description}
                            />
                            <FieldText
                                id="benefits"
                                name="benefits"
                                label="Benefits"
                                defaultValue={offering?.benefits ?? ''}
                                maxLength={3000}
                                error={errors.benefits}
                            />
                            <FieldText
                                id="entry-privileges"
                                name="entry_privileges"
                                label="Entry privileges"
                                defaultValue={offering?.entry_privileges}
                                required
                                maxLength={3000}
                                error={errors.entry_privileges}
                            />
                            <div className="flex flex-wrap gap-2 border-t pt-4">
                                <Button disabled={processing}>
                                    {processing ? 'Saving…' : 'Save offering'}
                                </Button>
                                <Button asChild variant="outline">
                                    <Link
                                        href={
                                            offering
                                                ? show(offering.id)
                                                : index()
                                        }
                                    >
                                        Cancel
                                    </Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </CatalogPanel>
        </CatalogPage>
    );
}
