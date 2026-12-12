import type { CheckInMethod } from '@/types/entry';

export const methodLabels: Record<CheckInMethod, string> = {
    qr: 'Membership QR',
    member_number: 'Member number',
};

const reasons: Record<string, string> = {
    eligible: 'A confirmed entitlement is currently eligible for entry.',
    authorized: 'The visit was recorded.',
    no_confirmed_entitlement:
        'No confirmed membership or day pass grants entry.',
    expired: 'The confirmed entitlement has expired.',
    upcoming: 'The confirmed entitlement has not started yet.',
    inactive_account: 'The member account is inactive.',
    invalid_identifier:
        'This is not a recognized membership QR or member number.',
    revoked_identifier:
        'This membership QR was revoked. Ask for the current card.',
    privilege_denied:
        'The confirmed entitlement does not match an approved entry rule at this time.',
    policy_unconfigured: 'The gym’s approved entry rules are not configured.',
    already_recorded:
        'This request already recorded a visit. No new visit was added.',
    recently_recorded:
        'A recent visit falls inside the gym’s repeat check-in window.',
};

export function entryMessage(reason: string): string {
    return (
        reasons[reason] ?? 'The server could not resolve this entry request.'
    );
}
