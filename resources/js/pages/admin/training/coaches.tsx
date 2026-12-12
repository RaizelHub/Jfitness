import { Link } from '@inertiajs/react';
import {
    CatalogBadge,
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
    Pager,
} from '@/components/membership/catalog';
import AdminTrainingNav from '@/components/training/admin-nav';
import { Button } from '@/components/ui/button';
import { create, edit, photo } from '@/routes/admin/training/coaches';
import type { PageResults } from '@/types/membership';
import type { Coach } from '@/types/training';

export default function Coaches({ coaches }: { coaches: PageResults<Coach> }) {
    return (
        <CatalogPage
            title="Coach directory"
            action={
                <Button asChild>
                    <Link href={create()}>Add coach</Link>
                </Button>
            }
        >
            <AdminTrainingNav current="coaches" />
            {!coaches.data.length && (
                <EmptyCatalog>No coach profiles have been added.</EmptyCatalog>
            )}
            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                {coaches.data.map((coach) => (
                    <CatalogPanel key={coach.id}>
                        <div className="flex items-start gap-3">
                            {coach.has_photo && (
                                <img
                                    src={photo.url(coach.id)}
                                    alt=""
                                    width={56}
                                    height={56}
                                    className="size-14 rounded-lg object-cover"
                                    loading="lazy"
                                />
                            )}
                            <div className="min-w-0">
                                <h2 className="font-semibold break-words">
                                    {coach.name}
                                </h2>
                                <CatalogBadge positive={coach.active}>
                                    {coach.active ? 'Active' : 'Inactive'}
                                </CatalogBadge>
                            </div>
                        </div>
                        <p className="mt-3 text-sm text-muted-foreground">
                            {coach.services
                                .map((service) => service.name)
                                .join(', ') || 'No services assigned'}
                        </p>
                        <Button variant="outline" asChild className="mt-3">
                            <Link href={edit(coach.id)}>Edit profile</Link>
                        </Button>
                    </CatalogPanel>
                ))}
            </div>
            <Pager page={coaches} />
        </CatalogPage>
    );
}
