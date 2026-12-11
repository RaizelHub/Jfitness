export type MembershipStatus = 'none' | 'upcoming' | 'active' | 'expired';

export type PageResults<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type Category = {
    id: number;
    name: string;
    description: string | null;
    requires_identification: boolean;
    active: boolean;
};

export type Offering = {
    id: number;
    type: 'membership' | 'day_pass';
    name: string;
    description: string | null;
    base_price_cents: number;
    duration: number;
    duration_unit: 'hours' | 'days' | 'weeks' | 'months';
    benefits: string | null;
    entry_privileges: string;
    available_from: string | null;
    available_until: string | null;
    published: boolean;
    archived_at: string | null;
};

export type SchedulePromotion = {
    id: number;
    name: string;
    description: string | null;
    starts_on: string;
    ends_on: string;
    discount_type: 'fixed' | 'percentage';
    discount_value: number;
    active: boolean;
    rate_category_id: number | null;
    offerings?: Pick<Offering, 'id' | 'name'>[];
};

type MemberUser = {
    id: number;
    name: string;
    email: string;
    email_verified_at: string | null;
    created_at: string;
};

export type DirectoryMember = {
    id: number;
    number: string;
    archived_at: string | null;
    user: MemberUser;
    membership_status: MembershipStatus;
};

export type Eligibility = {
    id: number;
    rate_category_id: number;
    status: 'pending' | 'approved' | 'rejected';
    rejection_reason: string | null;
    reviewed_at: string | null;
    identification_checked: boolean;
    reviewer?: { name: string } | null;
    category?: Pick<
        Category,
        'id' | 'name' | 'requires_identification' | 'active'
    >;
    member?: Pick<DirectoryMember, 'id' | 'number' | 'archived_at'> & {
        user: Pick<MemberUser, 'name'>;
    };
};

export type MembershipTerm = {
    id: number;
    starts_at: string;
    expires_at: string;
    snapshot: { offering?: { name: string }; total_cents?: number };
};

export type PendingPurchase = {
    id: number;
    purpose: 'purchase' | 'renewal';
    status: 'pending_payment' | 'paid';
    total_cents: number;
    created_at: string;
    snapshot: {
        offering: Pick<Offering, 'name' | 'type'>;
        price_label: string;
    };
};

export type PriceChoice = { label: string; price_cents: number };
