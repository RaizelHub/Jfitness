import { Link, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import {
    CatalogPage,
    CatalogPanel,
    FieldInput,
    FieldSelect,
    FieldText,
} from '@/components/membership/catalog';
import { weekdays } from '@/components/training/ui';
import { Button } from '@/components/ui/button';
import { index, photo, store, update } from '@/routes/admin/training/coaches';
import type { Availability, Coach, ServiceOption } from '@/types/training';

export default function CoachForm({
    coach,
    services,
}: {
    coach: Coach | null;
    services: ServiceOption[];
}) {
    const form = useForm({
        _method: coach ? 'PUT' : null,
        name: coach?.name ?? '',
        biography: coach?.biography ?? '',
        specializations: coach?.specializations ?? '',
        qualifications: coach?.qualifications ?? '',
        active: coach?.active ?? true,
        photo: null as File | null,
        remove_photo: false,
        service_ids: coach?.services.map((service) => service.id) ?? [],
        availability: coach?.availability ?? ([] as Availability[]),
    });

    function changeWindow(index: number, updates: Partial<Availability>) {
        form.setData(
            'availability',
            form.data.availability.map((window, i) =>
                i === index ? { ...window, ...updates } : window,
            ),
        );
    }

    return (
        <CatalogPage
            title={coach ? 'Edit coach' : 'Add coach'}
            action={
                <Button asChild variant="outline">
                    <Link href={index()}>Coach directory</Link>
                </Button>
            }
        >
            <form
                className="max-w-3xl space-y-5"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post(coach ? update.url(coach.id) : store.url(), {
                        forceFormData: true,
                    });
                }}
            >
                <CatalogPanel title="Profile">
                    <div className="grid gap-4">
                        <FieldInput
                            id="coach-name"
                            label="Name"
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                            error={form.errors.name}
                            required
                        />
                        <FieldText
                            id="biography"
                            label="Biography"
                            value={form.data.biography}
                            onChange={(e) =>
                                form.setData('biography', e.target.value)
                            }
                            error={form.errors.biography}
                        />
                        <FieldText
                            id="specializations"
                            label="Specializations"
                            value={form.data.specializations}
                            onChange={(e) =>
                                form.setData('specializations', e.target.value)
                            }
                            error={form.errors.specializations}
                        />
                        <FieldText
                            id="qualifications"
                            label="Qualifications"
                            value={form.data.qualifications}
                            onChange={(e) =>
                                form.setData('qualifications', e.target.value)
                            }
                            error={form.errors.qualifications}
                        />
                        {coach?.has_photo && (
                            <img
                                src={photo.url(coach.id)}
                                alt="Current coach photo"
                                className="size-24 rounded-lg object-cover"
                            />
                        )}
                        <FieldInput
                            id="photo"
                            label="Profile photo"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            onChange={(e) =>
                                form.setData(
                                    'photo',
                                    e.target.files?.[0] ?? null,
                                )
                            }
                            error={form.errors.photo}
                        />
                        {coach?.has_photo && (
                            <label className="flex min-h-11 items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={form.data.remove_photo}
                                    onChange={(e) =>
                                        form.setData(
                                            'remove_photo',
                                            e.target.checked,
                                        )
                                    }
                                />
                                Remove current photo
                            </label>
                        )}
                        <label className="flex min-h-11 items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={form.data.active}
                                onChange={(e) =>
                                    form.setData('active', e.target.checked)
                                }
                            />
                            Active coach
                        </label>
                    </div>
                </CatalogPanel>
                <CatalogPanel title="Available services">
                    {!services.length && (
                        <p className="text-sm text-muted-foreground">
                            Add a training service before assigning one.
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
                <CatalogPanel title="Weekly availability in Manila">
                    <p className="mb-3 text-sm text-muted-foreground">
                        Add a separate interval for time after midnight. Enter
                        24:00 to end at midnight.
                    </p>
                    <div className="space-y-3">
                        {form.data.availability.map((window, i) => (
                            <fieldset
                                key={i}
                                className="grid items-end gap-3 rounded-md border p-3 sm:grid-cols-[1fr_1fr_1fr_auto]"
                            >
                                <legend className="sr-only">
                                    Availability interval {i + 1}
                                </legend>
                                <FieldSelect
                                    id={'day-' + i}
                                    label="Day"
                                    value={window.day}
                                    onChange={(e) =>
                                        changeWindow(i, {
                                            day: Number(e.target.value),
                                        })
                                    }
                                >
                                    {weekdays.map((day, d) => (
                                        <option key={day} value={d + 1}>
                                            {day}
                                        </option>
                                    ))}
                                </FieldSelect>
                                <FieldInput
                                    id={'opens-' + i}
                                    type="time"
                                    label="From"
                                    value={window.opens}
                                    onChange={(e) =>
                                        changeWindow(i, {
                                            opens: e.target.value,
                                        })
                                    }
                                    required
                                />
                                <FieldInput
                                    id={'closes-' + i}
                                    label="Until (HH:MM)"
                                    value={window.closes}
                                    onChange={(e) =>
                                        changeWindow(i, {
                                            closes: e.target.value,
                                        })
                                    }
                                    pattern="(?:[01][0-9]|2[0-3]):[0-5][0-9]|24:00"
                                    required
                                />
                                <Button
                                    className="min-h-11"
                                    type="button"
                                    variant="outline"
                                    onClick={() =>
                                        form.setData(
                                            'availability',
                                            form.data.availability.filter(
                                                (_, j) => j !== i,
                                            ),
                                        )
                                    }
                                >
                                    Remove
                                </Button>
                            </fieldset>
                        ))}
                        <Button
                            variant="outline"
                            type="button"
                            onClick={() =>
                                form.setData('availability', [
                                    ...form.data.availability,
                                    { day: 1, opens: '08:00', closes: '17:00' },
                                ])
                            }
                        >
                            Add availability
                        </Button>
                        {Object.entries(form.errors)
                            .filter(([key]) => key.startsWith('availability'))
                            .map(([key, message]) => (
                                <InputError
                                    key={key}
                                    message={message}
                                    role="alert"
                                />
                            ))}
                    </div>
                </CatalogPanel>
                <Button disabled={form.processing} className="min-h-11">
                    {form.processing ? 'Saving…' : 'Save coach'}
                </Button>
            </form>
        </CatalogPage>
    );
}
