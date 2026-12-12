import { Link, useForm } from '@inertiajs/react';
import {
    CatalogPage,
    CatalogPanel,
    FieldInput,
    FieldSelect,
    FieldText,
} from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import { amountInput } from '@/lib/membership';
import { calendar } from '@/routes/admin/training';
import { store, update } from '@/routes/admin/training/sessions';
import type { Coach, TrainingService, TrainingSession } from '@/types/training';

export default function SessionForm({
    session,
    coaches,
    services,
}: {
    session: TrainingSession | null;
    coaches: Pick<Coach, 'id' | 'name' | 'services'>[];
    services: Pick<TrainingService, 'id' | 'name' | 'kind'>[];
}) {
    const form = useForm({
        title: session?.title ?? '',
        coach_profile_id: session?.coach_profile_id ?? '',
        training_service_id: session?.training_service_id ?? '',
        local_start: session?.local_start ?? '',
        duration: session?.duration ?? '',
        capacity: session?.capacity ?? '',
        fee: session ? amountInput(session.fee_cents) : '0.00',
        venue: session?.venue ?? '',
        equipment: session?.equipment ?? '',
        open: session?.open ?? false,
    });
    const assigned = coaches.filter((coach) =>
        coach.services.some(
            (service) => service.id === Number(form.data.training_service_id),
        ),
    );
    const individual = services.some(
        (service) =>
            service.id === Number(form.data.training_service_id) &&
            service.kind === 'personal',
    );

    return (
        <CatalogPage
            title={session ? 'Edit scheduled session' : 'Schedule a session'}
            action={
                <Button asChild variant="outline">
                    <Link href={calendar()}>Session calendar</Link>
                </Button>
            }
        >
            <form
                className="max-w-3xl space-y-5"
                onSubmit={(event) => {
                    event.preventDefault();
                    if (session) form.put(update.url(session.id));
                    else form.post(store.url());
                }}
            >
                <CatalogPanel>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="sm:col-span-2">
                            <FieldInput
                                id="title"
                                label="Session title"
                                value={form.data.title}
                                onChange={(e) =>
                                    form.setData('title', e.target.value)
                                }
                                error={form.errors.title}
                                required
                            />
                        </div>
                        <FieldSelect
                            id="service"
                            label="Training service"
                            value={form.data.training_service_id}
                            onChange={(e) => {
                                const id = Number(e.target.value);
                                form.setData((data) => ({
                                    ...data,
                                    training_service_id: id || '',
                                    coach_profile_id: '',
                                    capacity: services.some(
                                        (service) =>
                                            service.id === id &&
                                            service.kind === 'personal',
                                    )
                                        ? 1
                                        : data.capacity,
                                }));
                            }}
                            error={form.errors.training_service_id}
                            required
                        >
                            <option value="">Select service</option>
                            {services.map((service) => (
                                <option key={service.id} value={service.id}>
                                    {service.name} ·{' '}
                                    {service.kind === 'group'
                                        ? 'Group'
                                        : 'Personal'}
                                </option>
                            ))}
                        </FieldSelect>
                        <FieldSelect
                            id="coach"
                            label="Assigned coach"
                            value={form.data.coach_profile_id}
                            onChange={(e) =>
                                form.setData('coach_profile_id', e.target.value)
                            }
                            error={form.errors.coach_profile_id}
                            required
                        >
                            <option value="">Select coach</option>
                            {assigned.map((coach) => (
                                <option key={coach.id} value={coach.id}>
                                    {coach.name}
                                </option>
                            ))}
                        </FieldSelect>
                        <FieldInput
                            id="starts"
                            label="Start in Manila"
                            type="datetime-local"
                            value={form.data.local_start}
                            onChange={(e) =>
                                form.setData('local_start', e.target.value)
                            }
                            error={form.errors.local_start}
                            required
                        />
                        <FieldInput
                            id="duration"
                            label="Duration (minutes)"
                            type="number"
                            min={1}
                            max={1440}
                            value={form.data.duration}
                            onChange={(e) =>
                                form.setData('duration', e.target.value)
                            }
                            error={form.errors.duration}
                            required
                        />
                        <FieldInput
                            id="capacity"
                            label="Capacity"
                            type="number"
                            min={1}
                            max={1000}
                            readOnly={individual}
                            value={form.data.capacity}
                            onChange={(e) =>
                                form.setData('capacity', e.target.value)
                            }
                            error={form.errors.capacity}
                            required
                        />
                        <FieldInput
                            id="fee"
                            label="Session fee (PHP)"
                            inputMode="decimal"
                            value={form.data.fee}
                            onChange={(e) =>
                                form.setData('fee', e.target.value)
                            }
                            error={form.errors.fee}
                            required
                        />
                        <div className="sm:col-span-2">
                            <FieldInput
                                id="venue"
                                label="Venue"
                                value={form.data.venue}
                                onChange={(e) =>
                                    form.setData('venue', e.target.value)
                                }
                                error={form.errors.venue}
                                required
                            />
                        </div>
                        <div className="sm:col-span-2">
                            <FieldText
                                id="equipment"
                                label="Required equipment"
                                value={form.data.equipment}
                                onChange={(e) =>
                                    form.setData('equipment', e.target.value)
                                }
                                error={form.errors.equipment}
                            />
                        </div>
                        <label className="flex min-h-11 items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={form.data.open}
                                onChange={(e) =>
                                    form.setData('open', e.target.checked)
                                }
                            />
                            Open for reservations
                        </label>
                    </div>
                </CatalogPanel>
                <Button className="min-h-11" disabled={form.processing}>
                    {form.processing ? 'Saving…' : 'Save session'}
                </Button>
            </form>
        </CatalogPage>
    );
}
