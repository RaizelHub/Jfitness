import { Link } from '@inertiajs/react';
import {
    CatalogBadge,
    CatalogPage,
    CatalogPanel,
    EmptyCatalog,
} from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import { create, edit } from '@/routes/admin/payment-methods';
import type { PaymentMethod } from '@/types/payments';

export default function Methods({ methods }: { methods: PaymentMethod[] }) {
    return (
        <CatalogPage
            title="Payment methods"
            description="Enable gym-approved channels and configure what staff need to review a payment."
            action={
                <Button asChild>
                    <Link href={create()}>New method</Link>
                </Button>
            }
        >
            <CatalogPanel>
                {methods.length ? (
                    <ul className="divide-y">
                        {methods.map((method) => (
                            <li
                                key={method.id}
                                className="flex flex-wrap items-start justify-between gap-3 py-4"
                            >
                                <div className="min-w-0">
                                    <Link
                                        href={edit(method.id)}
                                        className="font-semibold break-words underline-offset-4 hover:underline"
                                    >
                                        {method.name}
                                    </Link>
                                    <p className="text-sm text-muted-foreground">
                                        {method.channel === 'cash'
                                            ? 'Staff recording at the front desk'
                                            : [
                                                  method.requires_reference &&
                                                      'Reference required',
                                                  method.requires_evidence &&
                                                      'Evidence required',
                                                  method.unique_reference &&
                                                      'Unique references',
                                              ]
                                                  .filter(Boolean)
                                                  .join(' · ') ||
                                              'Manual review'}
                                    </p>
                                </div>
                                <CatalogBadge positive={method.active}>
                                    {method.active ? 'Active' : 'Inactive'}
                                </CatalogBadge>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <EmptyCatalog>
                        The gym has not configured any payment methods.
                    </EmptyCatalog>
                )}
            </CatalogPanel>
        </CatalogPage>
    );
}
