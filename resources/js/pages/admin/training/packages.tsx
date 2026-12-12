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
import { pesos } from '@/lib/membership';
import { create, edit } from '@/routes/admin/training/packages';
import type { PageResults } from '@/types/membership';
import type { TrainingPackage } from '@/types/training';

export default function TrainingPackages({
    packages,
}: {
    packages: PageResults<TrainingPackage>;
}) {
    return (
        <CatalogPage
            title="Training packages"
            action={
                <Button asChild>
                    <Link href={create()}>Add package</Link>
                </Button>
            }
        >
            <AdminTrainingNav current="packages" />
            {!packages.data.length && (
                <EmptyCatalog>
                    No prepaid training packages have been configured.
                </EmptyCatalog>
            )}
            <div className="grid gap-4 md:grid-cols-2">
                {packages.data.map((item) => (
                    <CatalogPanel key={item.id}>
                        <div className="flex flex-wrap items-start justify-between gap-2">
                            <h2 className="text-lg font-semibold">
                                {item.offering.name}
                            </h2>
                            <CatalogBadge positive={item.offering.published}>
                                {item.offering.published
                                    ? 'Published'
                                    : 'Unpublished'}
                            </CatalogBadge>
                        </div>
                        <p className="mt-2 text-sm">
                            {pesos(item.offering.base_price_cents)} ·{' '}
                            {item.credits} sessions · {item.offering.duration}{' '}
                            {item.offering.duration_unit} validity
                        </p>
                        <p className="mt-2 text-sm text-muted-foreground">
                            {item.services
                                .map((service) => service.name)
                                .join(', ')}
                        </p>
                        <Button className="mt-4" asChild variant="outline">
                            <Link href={edit(item.id)}>Edit package</Link>
                        </Button>
                    </CatalogPanel>
                ))}
            </div>
            <Pager page={packages} />
        </CatalogPage>
    );
}
