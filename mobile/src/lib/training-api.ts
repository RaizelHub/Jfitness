import { requestJson } from '@/lib/api';
import { withMember } from '@/lib/membership-api';

export type TrainingSession = {
    id: number;
    title: string;
    starts_at: string;
    ends_at: string;
    cancelled_at: string | null;
    service: { id: number; name: string; kind: string };
    venue: string | null;
    equipment: string | null;
    fee_cents: number;
    currency: 'PHP';
    spots_remaining: number;
};

export type TrainingBooking = {
    id: number;
    status: string;
    session: TrainingSession;
    prepaid_balance_id: number | null;
    booked_at: string | null;
    cancelled_at: string | null;
    can_cancel: boolean;
    attendance: {
        outcome: 'attended' | 'missed';
        recorded_at: string;
        credit_deducted: boolean;
    } | null;
};

export type PrepaidBalance = {
    id: number;
    package_name: string | null;
    starts_at: string;
    expires_at: string;
    credits_granted: number;
    credits_remaining: number;
    credits_held: number;
    credits_unreserved: number;
};

export async function reserveSession(sessionId: number) {
    return withMember((bearer) =>
        requestJson<TrainingBooking>(
            `/training/sessions/${sessionId}/bookings`,
            { method: 'POST', bearer, body: {} },
        ),
    );
}

export async function cancelBooking(bookingId: number) {
    return withMember((bearer) =>
        requestJson<TrainingBooking>(
            `/training/bookings/${bookingId}/cancel`,
            { method: 'POST', bearer, body: {} },
        ),
    );
}
