import { Form, Link } from '@inertiajs/react';
import VisitTable from '@/components/entry/visit-table';
import {
    CatalogPage,
    CatalogPanel,
    FieldInput,
    FieldSelect,
    Pager,
} from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import { index as checkIn } from '@/routes/admin/check-in';
import { index } from '@/routes/admin/visits';
import type { AdminVisit, CheckInMethod } from '@/types/entry';
import type { PageResults } from '@/types/membership';

export default function VisitHistory({
    visits,
    filters,
}: {
    visits: PageResults<AdminVisit>;
    filters: { search?: string; date?: string; method?: CheckInMethod };
}) {
    return (
        <CatalogPage
            title="Visit history"
            description="Search recorded check-ins by member, Manila date or check-in method."
            action={
                <Button asChild>
                    <Link href={checkIn()}>Front-desk check-in</Link>
                </Button>
            }
        >
            <CatalogPanel>
                <Form
                    {...index.form()}
                    className="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <FieldInput
                                id="visit-search"
                                name="search"
                                label="Member name or number"
                                type="search"
                                defaultValue={filters.search ?? ''}
                                error={errors.search}
                            />
                            <FieldInput
                                id="visit-date"
                                name="date"
                                label="Manila date"
                                type="date"
                                defaultValue={filters.date ?? ''}
                                error={errors.date}
                            />
                            <FieldSelect
                                id="visit-method"
                                name="method"
                                label="Check-in method"
                                defaultValue={filters.method ?? ''}
                                error={errors.method}
                            >
                                <option value="">All methods</option>
                                <option value="qr">Membership QR</option>
                                <option value="member_number">
                                    Member number
                                </option>
                            </FieldSelect>
                            <Button className="h-11" disabled={processing}>
                                {processing ? 'Searching…' : 'Apply filters'}
                            </Button>
                        </>
                    )}
                </Form>
            </CatalogPanel>
            <CatalogPanel
                title={
                    visits.total +
                    (visits.total === 1
                        ? ' recorded visit'
                        : ' recorded visits')
                }
            >
                <VisitTable
                    visits={visits.data}
                    empty="No authorized visits match these filters."
                />
                <Pager page={visits} />
            </CatalogPanel>
        </CatalogPage>
    );
}
