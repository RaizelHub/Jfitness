import { Form, Link } from '@inertiajs/react';
import {
    CatalogPage,
    CatalogPanel,
    FieldInput,
    FieldSelect,
    FieldText,
} from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import { index, store, update } from '@/routes/admin/rates';
import type { Category } from '@/types/membership';

export default function RateForm({ category }: { category: Category | null }) {
    return (
        <CatalogPage
            title={category ? 'Edit rate category' : 'New rate category'}
        >
            <CatalogPanel className="max-w-2xl">
                <Form
                    {...(category ? update.form(category.id) : store.form())}
                    className="space-y-5"
                    disableWhileProcessing
                >
                    {({ errors, processing }) => (
                        <>
                            <FieldInput
                                id="rate-name"
                                name="name"
                                label="Category name"
                                required
                                maxLength={100}
                                defaultValue={category?.name}
                                error={errors.name}
                            />
                            <FieldText
                                id="rate-description"
                                name="description"
                                label="Description"
                                maxLength={2000}
                                defaultValue={category?.description ?? ''}
                                error={errors.description}
                            />
                            <div className="grid gap-4 sm:grid-cols-2">
                                <FieldSelect
                                    id="rate-active"
                                    name="active"
                                    label="Availability"
                                    defaultValue={
                                        category?.active === false ? '0' : '1'
                                    }
                                    error={errors.active}
                                >
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </FieldSelect>
                                <FieldSelect
                                    id="rate-identification"
                                    name="requires_identification"
                                    label="Supporting identification"
                                    defaultValue={
                                        category?.requires_identification
                                            ? '1'
                                            : '0'
                                    }
                                    error={errors.requires_identification}
                                >
                                    <option value="0">Optional</option>
                                    <option value="1">
                                        Required for approval
                                    </option>
                                </FieldSelect>
                            </div>
                            <div className="flex flex-wrap gap-2 border-t pt-4">
                                <Button disabled={processing}>
                                    {processing ? 'Saving…' : 'Save category'}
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
