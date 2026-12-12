import { Link, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import {
    CatalogPage,
    CatalogPanel,
    FieldInput,
    FieldSelect,
    FieldText,
} from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import { amountInput } from '@/lib/membership';
import { index, store, update } from '@/routes/admin/training/packages';
import type { ServiceOption, TrainingPackage } from '@/types/training';

export default function TrainingPackageForm({
    package: item,
    services,
}: {
    package: TrainingPackage | null;
    services: ServiceOption[];
}) {
    const form = useForm({
        name: item?.offering.name ?? '',
        benefits: item?.offering.benefits ?? '',
        price: item ? amountInput(item.offering.base_price_cents) : '',
        credits: item?.credits ?? '',
        duration: item?.offering.duration ?? '',
        duration_unit: item?.offering.duration_unit ?? 'days',
        published: item?.offering.published ?? false,
        service_ids: item?.services.map((service) => service.id) ?? [],
    });

    return (
        <CatalogPage
            title={item ? 'Edit training package' : 'Add training package'}
            action={
                <Button asChild variant="outline">
                    <Link href={index()}>Training packages</Link>
                </Button>
            }
        >
            <form
                className="max-w-3xl space-y-5"
                onSubmit={(event) => {
                    event.preventDefault();
                    if (item) form.put(update.url(item.id));
                    else form.post(store.url());
                }}
            >
                <CatalogPanel>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <FieldInput
                            id="package-name"
                            label="Package name"
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                            error={form.errors.name}
                            required
                        />
                        <FieldInput
                            id="package-price"
                            label="Price (PHP)"
                            inputMode="decimal"
                            value={form.data.price}
                            onChange={(e) =>
                                form.setData('price', e.target.value)
                            }
                            error={form.errors.price}
                            required
                        />
                        <FieldInput
                            id="credits"
                            type="number"
                            min={1}
                            label="Prepaid sessions"
                            value={form.data.credits}
                            onChange={(e) =>
                                form.setData('credits', e.target.value)
                            }
                            error={form.errors.credits}
                            required
                        />
                        <FieldInput
                            id="validity"
                            type="number"
                            min={1}
                            label="Validity length"
                            value={form.data.duration}
                            onChange={(e) =>
                                form.setData('duration', e.target.value)
                            }
                            error={form.errors.duration}
                            required
                        />
                        <FieldSelect
                            id="unit"
                            label="Validity unit"
                            value={form.data.duration_unit}
                            onChange={(e) =>
                                form.setData('duration_unit', e.target.value)
                            }
                            error={form.errors.duration_unit}
                        >
                            {['hours', 'days', 'weeks', 'months'].map(
                                (unit) => (
                                    <option key={unit}>{unit}</option>
                                ),
                            )}
                        </FieldSelect>
                        <label className="flex min-h-11 items-end gap-2 pb-3 text-sm">
                            <input
                                type="checkbox"
                                checked={form.data.published}
                                onChange={(e) =>
                                    form.setData('published', e.target.checked)
                                }
                            />
                            Available for purchase
                        </label>
                        <div className="sm:col-span-2">
                            <FieldText
                                id="inclusions"
                                label="Package inclusions"
                                value={form.data.benefits}
                                onChange={(e) =>
                                    form.setData('benefits', e.target.value)
                                }
                                error={form.errors.benefits}
                            />
                        </div>
                    </div>
                </CatalogPanel>
                <CatalogPanel title="Eligible training services">
                    {!services.length && (
                        <p className="text-sm text-muted-foreground">
                            Add a training service before creating a package.
                        </p>
                    )}
                    {services.map((service) => (
                        <label
                            key={service.id}
                            className="flex min-h-11 items-center gap-2 text-sm"
                        >
                            <input
                                type="checkbox"
                                checked={form.data.service_ids.includes(
                                    service.id,
                                )}
                                onChange={(e) =>
                                    form.setData(
                                        'service_ids',
                                        e.target.checked
                                            ? [
                                                  ...form.data.service_ids,
                                                  service.id,
                                              ]
                                            : form.data.service_ids.filter(
                                                  (id) => id !== service.id,
                                              ),
                                    )
                                }
                            />
                            {service.name}
                            {service.active === false && ' (inactive)'}
                        </label>
                    ))}
                    <InputError message={form.errors.service_ids} />
                </CatalogPanel>
                <Button className="min-h-11" disabled={form.processing}>
                    {form.processing ? 'Saving…' : 'Save package'}
                </Button>
            </form>
        </CatalogPage>
    );
}
