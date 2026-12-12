export type CheckInMethod = 'qr' | 'member_number';

export type Visit = {
    id: number;
    checked_in_at: string;
    business_date: string;
};

export type AdminVisit = Visit & {
    method: CheckInMethod;
    member: { id: number; number: string; user: { name: string } };
    administrator: { name: string };
};

export type EntryTerm = {
    name: string;
    service_type: 'membership' | 'day_pass';
    status: 'upcoming' | 'active' | 'expired';
    starts_at: string;
    expires_at: string;
};

export type EntryPreview = {
    reason: string;
    member: { number: string; name: string } | null;
    term: EntryTerm | null;
};

export type EntryDecision = EntryPreview & {
    decision: 'granted' | 'denied' | 'duplicate';
    visit_id: number | null;
    recorded_at: string | null;
    replayed: boolean;
    visitCount: number;
    recent: AdminVisit[];
};
