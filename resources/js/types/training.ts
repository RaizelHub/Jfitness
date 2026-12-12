export type TrainingKind = 'group' | 'personal';
export type TrainingService = {
    id: number;
    name: string;
    kind: TrainingKind;
    active: boolean;
};
export type ServiceOption = Pick<TrainingService, 'id' | 'name'> &
    Partial<TrainingService>;
export type Availability = { day: number; opens: string; closes: string };
export type Coach = {
    id: number;
    name: string;
    biography: string | null;
    specializations: string | null;
    qualifications: string | null;
    availability: Availability[];
    has_photo: boolean;
    active: boolean;
    services: ServiceOption[];
};
export type TrainingSession = {
    id: number;
    coach_profile_id: number;
    training_service_id: number;
    title: string;
    starts_at: string;
    ends_at: string;
    local_start?: string;
    duration?: number;
    capacity: number;
    occupied?: number;
    fee_cents: number;
    venue: string;
    equipment: string | null;
    open: boolean;
    cancelled_at: string | null;
    coach: Pick<Coach, 'id' | 'name'>;
    service: Pick<TrainingService, 'id' | 'name' | 'kind'>;
};
export type TrainingPackage = {
    id: number;
    credits: number;
    offering: {
        name: string;
        benefits: string | null;
        base_price_cents: number;
        duration: number;
        duration_unit: string;
        published: boolean;
    };
    services: ServiceOption[];
};
export type BookingStatus = 'reserved' | 'attended' | 'cancelled' | 'missed';
export type TrainingMember = { number: string; user: { name: string } };
export type Deduction = {
    id: number;
    balance_before: number;
    balance_after: number;
    deducted_at: string;
    attendance?: { session_booking_id: number };
};
export type Balance = {
    id: number;
    credits_remaining: number;
    credits_granted: number;
    held?: number;
    starts_at: string;
    expires_at: string;
    snapshot: { name: string; services: ServiceOption[] };
    member?: TrainingMember;
};
export type Booking = {
    id: number;
    status: BookingStatus;
    session?: TrainingSession;
    package?: Balance;
    member?: TrainingMember;
    attendance?: {
        outcome: 'attended' | 'missed';
        recorded_at: string;
        deduction: Deduction | null;
    } | null;
};
