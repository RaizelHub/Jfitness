import type { Offering } from '@/types/membership';

type PaidOffering = Pick<Offering, 'name'> & {
    type: Offering['type'] | 'training_package';
};

export type PaymentStatus = 'pending' | 'confirmed' | 'rejected';

export type PaymentChannel = 'cash' | 'gcash' | 'maya' | 'bank_transfer';

export type PaymentMethod = {
    id: number;
    channel: PaymentChannel;
    name: string;
    instructions: string | null;
    active: boolean;
    requires_reference: boolean;
    requires_evidence: boolean;
    unique_reference: boolean;
};

export type PaymentPurchase = {
    id: number;
    status: 'pending_payment' | 'paid';
    total_cents: number;
    snapshot: {
        offering: PaidOffering;
        price_label: string;
    };
    member?: {
        id: number;
        number: string;
        archived_at: string | null;
        user: { name: string };
    };
};

export type Payment = {
    id: number;
    purchase_request_id: number;
    status: PaymentStatus;
    amount_cents: number;
    reference: string | null;
    method_snapshot: Pick<PaymentMethod, 'name' | 'channel'>;
    created_at: string;
    verified_at: string | null;
    rejection_reason: string | null;
    verifier?: { name: string } | null;
    purchase: PaymentPurchase;
    receipt: { id: number; number: string } | null;
};

export type Receipt = {
    id: number;
    number: string;
    amount_cents: number;
    business_date: string;
    confirmed_at: string;
    snapshot: {
        member: { name: string; number: string };
        offering: PaidOffering;
        payment_method: Pick<PaymentMethod, 'name'>;
        verifier: { name: string };
        period: { starts_at: string; expires_at: string };
        purpose: 'purchase' | 'renewal';
    };
};
