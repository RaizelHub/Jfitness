import { useForm } from '@inertiajs/react';
import {
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
    FieldInput,
    FieldSelect,
    Pager,
} from '@/components/membership/catalog';
import AdminTrainingNav from '@/components/training/admin-nav';
import { Button } from '@/components/ui/button';
import { store, update } from '@/routes/admin/training/services';
import type { PageResults } from '@/types/membership';
import type { TrainingService } from '@/types/training';

function ServiceEditor({ service }: { service?: TrainingService }) {
    const form = useForm({
        name: service?.name ?? '',
        kind: service?.kind ?? 'group',
        active: service?.active ?? true,
    });
    const key = service?.id ?? 'new';

    return (
        <form
            className="grid items-end gap-3 sm:grid-cols-[minmax(0,1fr)_auto_auto]"
            onSubmit={(event) => {
                event.preventDefault();
                if (service) {
                    form.transform(({ name, active }) => ({ name, active }));
                    form.put(update.url(service.id), { preserveScroll: true });
                } else {
                    form.post(store.url(), {
                        preserveScroll: true,
                        onSuccess: () => form.reset(),
                    });
                }
            }}
        >
            <FieldInput
                id={'name-' + key}
                label="Service name"
                value={form.data.name}
                onChange={(e) => form.setData('name', e.target.value)}
                required
                error={form.errors.name}
            />
            {!service && (
                <FieldSelect
                    id="new-kind"
                    label="Service type"
                    value={form.data.kind}
                    onChange={(e) =>
                        form.setData(
                            'kind',
                            e.target.value === 'personal'
                                ? 'personal'
                                : 'group',
                        )
                    }
                    error={form.errors.kind}
                >
                    <option value="group">Group class</option>
                    <option value="personal">Personal training</option>
                </FieldSelect>
            )}
            <label className="flex min-h-11 items-center gap-2 text-sm">
                <input
                    type="checkbox"
                    checked={form.data.active}
                    onChange={(e) => form.setData('active', e.target.checked)}
                />
                Active
            </label>
            <Button className="min-h-11" disabled={form.processing}>
                {form.processing
                    ? 'Saving…'
                    : service
                      ? 'Save service'
                      : 'Add service'}
            </Button>
        </form>
    );
}

export default function TrainingServices({
    services,
}: {
    services: PageResults<TrainingService>;
}) {
    return (
        <CatalogPage title="Training services">
            <AdminTrainingNav current="services" />
            <CatalogPanel title="Add service">
                <ServiceEditor />
            </CatalogPanel>
            {!services.data.length && (
                <EmptyCatalog>No training services are available.</EmptyCatalog>
            )}
            {services.data.map((service) => (
                <CatalogPanel
                    key={service.id}
                    title={
                        service.kind === 'group'
                            ? 'Group class'
                            : 'Personal training'
                    }
                >
                    <ServiceEditor service={service} />
                </CatalogPanel>
            ))}
            <Pager page={services} />
        </CatalogPage>
    );
}
