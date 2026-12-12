import { TrainingLinks } from '@/components/training/ui';
import { calendar, services } from '@/routes/admin/training';
import { index as balances } from '@/routes/admin/training/balances';
import { index as bookings } from '@/routes/admin/training/bookings';
import { index as coaches } from '@/routes/admin/training/coaches';
import { index as packages } from '@/routes/admin/training/packages';

const pages = { calendar, coaches, services, packages, bookings, balances };
const labels = {
    calendar: 'Calendar',
    coaches: 'Coaches',
    services: 'Services',
    packages: 'Packages',
    bookings: 'Bookings',
    balances: 'Prepaid balances',
};

export default function AdminTrainingNav({
    current,
}: {
    current: keyof typeof pages;
}) {
    return (
        <TrainingLinks
            label="Admin training pages"
            links={Object.entries(pages).map(([key, route]) => ({
                label: labels[key as keyof typeof pages],
                href: route.url(),
                active: key === current,
            }))}
        />
    );
}
