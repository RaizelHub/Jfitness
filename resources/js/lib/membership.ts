import type {
    MembershipStatus,
    Offering,
    SchedulePromotion,
} from '@/types/membership';

const wholeAmount = new Intl.NumberFormat('en-PH');
const businessTime = new Intl.DateTimeFormat('en-PH', {
    timeZone: 'Asia/Manila',
    dateStyle: 'medium',
    timeStyle: 'short',
});
const calendar = new Intl.DateTimeFormat('en-PH', {
    timeZone: 'UTC',
    dateStyle: 'medium',
});

export const membershipLabels: Record<MembershipStatus, string> = {
    none: 'No membership',
    upcoming: 'Upcoming',
    active: 'Active',
    expired: 'Expired',
};

export function amountInput(cents: number): string {
    const digits = String(cents).padStart(3, '0');

    return digits.slice(0, -2) + '.' + digits.slice(-2);
}

export function pesos(cents: number): string {
    const [whole, fraction] = amountInput(cents).split('.');

    return '₱' + wholeAmount.format(BigInt(whole)) + '.' + fraction;
}

export function durationLabel(
    offering: Pick<Offering, 'duration' | 'duration_unit'>,
): string {
    const unit =
        offering.duration === 1
            ? offering.duration_unit.slice(0, -1)
            : offering.duration_unit;

    return offering.duration + ' ' + unit;
}

export function dateLabel(date: string): string {
    return calendar.format(new Date(date + 'T00:00:00Z'));
}

export function timeLabel(timestamp: string): string {
    const utc = timestamp.includes('T')
        ? timestamp
        : timestamp.replace(' ', 'T') + 'Z';

    return businessTime.format(new Date(utc));
}

export function offeringType(
    type: Offering['type'] | 'training_package',
): string {
    return {
        day_pass: 'Day pass',
        membership: 'Membership plan',
        training_package: 'Training package',
    }[type];
}

export function offeringStatus(offering: Offering): string {
    if (offering.archived_at) return 'Archived';

    return offering.published ? 'Published' : 'Unpublished';
}

export function promotionLabel(
    promotion: Pick<SchedulePromotion, 'discount_type' | 'discount_value'>,
): string {
    return promotion.discount_type === 'fixed'
        ? pesos(promotion.discount_value) + ' off'
        : amountInput(promotion.discount_value).replace(/\.00$/, '') + '% off';
}
