import type { ImagePickerAsset } from 'expo-image-picker';
import { requestMultipart, requestJson } from '@/lib/api';
import { withMember } from '@/lib/membership-api';

export type PaymentMethod = {
    id: number;
    channel: string;
    name: string;
    instructions: string | null;
    requires_reference: boolean;
    requires_evidence: boolean;
};

export type Payment = {
    id: number;
    purchase_id: number;
    offering_name: string | null;
    amount_cents: number;
    currency: 'PHP';
    status: 'pending' | 'confirmed' | 'rejected';
    method: string | null;
    reference: string | null;
    has_evidence: boolean;
    rejection_reason: string | null;
    receipt_id: number | null;
    submitted_at: string | null;
    reviewed_at: string | null;
};

export type Receipt = {
    id: number;
    number: string;
    payment_id: number;
    amount_cents: number;
    currency: 'PHP';
    confirmed_at: string;
    business_date: string;
    member: { name: string | null; number: string | null };
    offering: { name: string | null; type: string | null };
    payment_method: string | null;
    purpose: string | null;
    period: { starts_at: string | null; expires_at: string | null };
};

export async function submitPayment(
    purchaseId: number,
    methodId: number,
    reference: string,
    evidence?: ImagePickerAsset,
) {
    return withMember(async (bearer) => {
        const form = new FormData();
        form.append('payment_method_id', String(methodId));
        if (reference.trim()) form.append('reference', reference.trim());
        if (evidence) {
            const extension =
                evidence.mimeType === 'image/png'
                    ? 'png'
                    : evidence.mimeType === 'image/webp'
                      ? 'webp'
                      : 'jpg';
            form.append(
                'evidence',
                {
                    uri: evidence.uri,
                    name: evidence.fileName ?? `payment-evidence.${extension}`,
                    type: evidence.mimeType ?? 'image/jpeg',
                } as unknown as Blob,
            );
        }
        return requestMultipart<Payment>(
            `/purchases/${purchaseId}/payments`,
            bearer,
            form,
        );
    });
}

export async function receipt(id: number) {
    return withMember(async (bearer) => {
        const data = await requestJson<Receipt>(`/receipts/${id}`, { bearer });
        if (!data) throw new Error('Receipt unavailable.');
        return data;
    });
}
