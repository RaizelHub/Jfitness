import * as Print from 'expo-print';
import * as Sharing from 'expo-sharing';
import { useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Text, View } from 'react-native';
import { ActionButton } from '@/components/action-button';
import {
    dateLabel,
    Detail,
    MemberScreen,
    pesos,
    QueryBody,
    Section,
} from '@/components/member-ui';
import { ApiError } from '@/lib/api';
import { useMemberQuery } from '@/lib/membership-api';
import type { Receipt } from '@/lib/payments-api';
import { receiptHtml } from '@/lib/receipt-html';

export default function ReceiptDetailsScreen() {
    const { receiptId: rawId } = useLocalSearchParams<{ receiptId: string }>();
    const id = Number(rawId);
    if (!Number.isSafeInteger(id) || id < 1) {
        return (
            <MemberScreen title="RECEIPT" back="/receipts/index">
                <Text className="text-muted">This receipt is unavailable.</Text>
            </MemberScreen>
        );
    }
    return <ReceiptDetails key={id} id={id} />;
}

function ReceiptDetails({ id }: { id: number }) {
    const receipt = useMemberQuery<Receipt>(`/receipts/${id}`);
    const [downloading, setDownloading] = useState(false);
    const [downloadError, setDownloadError] = useState('');

    async function download() {
        if (!receipt.data || downloading) return;
        setDownloading(true);
        setDownloadError('');
        try {
            const file = await Print.printToFileAsync({
                html: receiptHtml(receipt.data),
            });
            if (!(await Sharing.isAvailableAsync())) {
                throw new ApiError(0, 'sharing_unavailable', 'PDF sharing is unavailable on this device.');
            }
            await Sharing.shareAsync(file.uri, {
                mimeType: 'application/pdf',
                dialogTitle: `Receipt ${receipt.data.number}`,
                UTI: 'com.adobe.pdf',
            });
        } catch {
            setDownloadError('The receipt PDF could not be prepared or shared.');
        } finally {
            setDownloading(false);
        }
    }

    return (
        <MemberScreen title="DIGITAL RECEIPT" back="/receipts/index" refreshing={receipt.isRefetching} onRefresh={() => void receipt.refetch()}>
            <QueryBody query={receipt}>
                {(data) => (
                    <View className="border-line bg-surface gap-3 rounded-lg border p-4">
                        <Text className="text-orange text-sm font-bold">JFitness Gym · Official receipt</Text>
                        <Text className="text-ink text-xl font-bold">{data.number}</Text>
                        <Detail label="Member" value={data.member.name ?? '—'} />
                        <Detail label="Member number" value={data.member.number ?? '—'} />
                        <Detail label="Offering" value={data.offering.name ?? 'Gym service'} />
                        <Detail label="Purpose" value={data.purpose ?? 'Purchase'} />
                        <Detail label="Payment method" value={data.payment_method ?? '—'} />
                        <Detail label="Confirmed" value={dateLabel(data.confirmed_at, true)} />
                        <Detail label="Business date" value={data.business_date} />
                        {data.period.starts_at && <Detail label="Valid from" value={dateLabel(data.period.starts_at)} />}
                        {data.period.expires_at && <Detail label="Valid through" value={dateLabel(data.period.expires_at)} />}
                        <View className="border-line border-t pt-3">
                            <Detail label="Total paid" value={pesos(data.amount_cents)} />
                        </View>
                    </View>
                )}
            </QueryBody>
            {receipt.data && (
                <Section title="Save a copy">
                    <Text className="text-muted text-sm">
                        Create a PDF from this server-issued receipt and choose where to save or share it.
                    </Text>
                    <ActionButton label={downloading ? 'Preparing receipt' : 'Download / share PDF'} disabled={downloading} onPress={() => void download()} />
                    {downloadError && <Text accessibilityRole="alert" className="text-orange">{downloadError}</Text>}
                </Section>
            )}
        </MemberScreen>
    );
}
