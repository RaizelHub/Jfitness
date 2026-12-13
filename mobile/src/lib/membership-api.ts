import { useQuery } from '@tanstack/react-query';
import { ApiError, api, requestPage, type MemberProfile } from '@/lib/api';
import { secureTokens } from '@/lib/secure-tokens';
import { useSession } from '@/stores/session';

export type Term = {
    name: string;
    service_type: 'membership' | 'day_pass';
    status: 'active' | 'upcoming' | 'expired';
    starts_at: string;
    expires_at: string;
    remaining_days: number | null;
};

export type Membership = {
    status: Term['status'] | 'none';
    current_membership: Term | null;
    active_passes: (Term & { id: number })[];
};

export type Purchase = {
    id: number;
    offering_id: number;
    offering_name: string | null;
    purpose: 'purchase' | 'renewal';
    total_cents: number;
    status: string;
    latest_payment_status?: 'pending' | 'confirmed' | 'rejected' | null;
};

export type Dashboard = {
    profile: MemberProfile;
    current_membership: Term | null;
    prepaid_sessions_remaining: number;
    recent_visits: { checked_in_at: string; business_date: string }[];
    upcoming_bookings: { id: number; title: string; starts_at: string }[];
    pending_request: Purchase | null;
    latest_payment: { status: string; amount_cents: number } | null;
};

export type Offering = {
    id: number;
    type: 'membership' | 'day_pass';
    name: string;
    description: string | null;
    base_price_cents: number;
    duration: number;
    duration_unit: string;
    benefits: string | null;
};

export type Quote = {
    offering: Offering;
    prices: Record<string, { label: string; price_cents: number }>;
    can_renew: boolean;
    pending: boolean;
};

export type Rates = {
    advertised_rates: { name: string; amount_cents: number }[];
    categories: {
        id: number;
        name: string;
        description: string | null;
        approved: boolean;
        requires_identification: boolean;
    }[];
};

type Path = `/${string}`;

export async function withMember<T>(
    run: (bearer: string) => Promise<T>,
): Promise<T> {
    const session = useSession.getState().session;
    if (session.status !== 'member')
        throw new ApiError(401, 'unauthenticated', 'Sign in to continue.');
    const token = await secureTokens.read('member');
    if (!token || session.profile.number !== memberNumber()) {
        void useSession.getState().restore();
        throw new ApiError(401, 'unauthenticated', 'Sign in to continue.');
    }
    try {
        return await run(token.bearer);
    } catch (error) {
        if (
            error instanceof ApiError &&
            (error.status === 401 ||
                error.code === 'verification_required' ||
                error.code === 'forbidden') &&
            session.profile.number === memberNumber()
        ) {
            void useSession.getState().restore();
        }
        throw error;
    }
}

function memberNumber() {
    const session = useSession.getState().session;
    return session.status === 'member' ? session.profile.number : undefined;
}

export const memberDataKey = ['member-data'] as const;

export function useMemberQuery<T>(path: Path) {
    return useMemberData(path, (bearer) => readMember<T>(path, bearer));
}

export function useMemberPage<T>(path: Path, page: number) {
    const separator = path.includes('?') ? '&' : '?';
    const address = `${path}${separator}per_page=10&page=${page}` as const;
    return useMemberData(address, (bearer) => requestPage<T>(address, bearer));
}

export function useMemberData<T>(
    path: Path,
    run: (bearer: string) => Promise<T>,
    gcTime?: number,
) {
    const number = useSession((state) =>
        state.session.status === 'member'
            ? state.session.profile.number
            : undefined,
    );
    return useQuery({
        queryKey: [...memberDataKey, number, path],
        queryFn: () => withMember(run),
        enabled: Boolean(number),
        refetchOnWindowFocus: 'always',
        retry: false,
        gcTime,
    });
}

async function readMember<T>(path: Path, bearer: string, body?: object) {
    const data = await api.requestJson<T>(path, {
        bearer,
        ...(body ? { method: 'POST', body } : {}),
    });
    if (data === undefined)
        throw new ApiError(
            200,
            'invalid_response',
            'JFitness returned an unexpected response.',
        );
    return data;
}

export function createPurchase(
    id: number,
    input: {
        price_option: string;
        expected_price_cents: number;
        purpose: Purchase['purpose'];
    },
) {
    return withMember((bearer) =>
        readMember<Purchase>(`/offerings/${id}/requests`, bearer, input),
    );
}
