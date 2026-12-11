import { Link } from '@inertiajs/react';
import {
    CatalogBadge,
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
    Pager,
} from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import { create, edit } from '@/routes/admin/rates';
import type { Category, PageResults } from '@/types/membership';

export default function Rates({
    categories,
}: {
    categories: PageResults<Category>;
}) {
    return (
        <CatalogPage
            title="Rate categories"
            description="Configure eligibility categories. Set their prices on individual offerings."
            action={
                <Button asChild>
                    <Link href={create()}>New category</Link>
                </Button>
            }
        >
            <CatalogPanel>
                {categories.data.length ? (
                    <ul className="divide-y">
                        {categories.data.map((category) => (
                            <li
                                key={category.id}
                                className="flex flex-wrap items-start justify-between gap-3 py-4"
                            >
                                <div className="min-w-0">
                                    <Link
                                        href={edit(category.id)}
                                        className="font-semibold break-words underline-offset-4 hover:underline"
                                    >
                                        {category.name}
                                    </Link>
                                    {category.description && (
                                        <p className="mt-1 text-sm break-words text-muted-foreground">
                                            {category.description}
                                        </p>
                                    )}
                                    {category.requires_identification && (
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            Identification review required
                                        </p>
                                    )}
                                </div>
                                <CatalogBadge positive={category.active}>
                                    {category.active ? 'Active' : 'Inactive'}
                                </CatalogBadge>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <EmptyCatalog>
                        No rate categories are configured.
                    </EmptyCatalog>
                )}
                <Pager page={categories} />
            </CatalogPanel>
        </CatalogPage>
    );
}
