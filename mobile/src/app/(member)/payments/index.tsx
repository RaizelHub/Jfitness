import { Link } from 'expo-router';
import { useState } from 'react';
import { Text, View } from 'react-native';
import { ActionButton } from '@/components/action-button';
import {
    dateLabel,
    Detail,
    MemberScreen,
    Pager,
    pesos,
    QueryBody,
    Section,
    statusLabel,
} from '@/components/member-ui';
import { useMemberPage } from '@/lib/membership-api';
import type { Payment } from '@/lib/payments-api';

export default function PaymentsScreen() {
    const [page, setPage] = useState(1);
    const payments = useMemberPage<Payment>('/payments', page);

    return (
        <MemberScreen
            title="PAYMENTS"
            back="/dashboard"
            refreshing={payments.isRefetching}
            onRefresh={() => void payments.refetch()}
        >
            <View className="flex-row gap-3">
                <Link href="/receipts/index" asChild>
                    <ActionButton
                        className="flex-1"
                        label="Digital receipts"
                        variant="outline"
                    />
                </Link>
                <Link href="/membership" asChild>
                    <ActionButton
                        className="flex-1"
                        label="Membership"
                        variant="outline"
                    />
                </Link>
            </View>
            <Section title="Payment history">
                <QueryBody query={payments}>
                    {(data) => (
                        <>
                            {data.items.map((payment) => (
                                <View
                                    key={payment.id}
                                    className="border-line gap-1 border-b pb-3"
                                >
                                    <Detail
                                        label={
                                            payment.offering_name ??
                                            `Payment #${payment.id}`
                                        }
                                        value={pesos(payment.amount_cents)}
                                    />
                                    <Detail
                                        label="Status"
                                        value={
                                            statusLabel[payment.status] ??
                                            payment.status
                                        }
                                    />
                                    {payment.method && (
                                        <Detail
                                            label="Method"
                                            value={payment.method}
                                        />
                                    )}
                                    {payment.submitted_at && (
                                        <Detail
                                            label="Submitted"
                                            value={dateLabel(
                                                payment.submitted_at,
                                                true,
                                            )}
                                        />
                                    )}
                                    {payment.rejection_reason && (
                                        <Text className="text-orange text-sm">
                                            {payment.rejection_reason}
                                        </Text>
                                    )}
                                    {payment.receipt_id && (
                                        <Link
                                            href={{
                                                pathname: '/receipts/[receiptId]',
                                                params: {
                                                    receiptId: String(
                                                        payment.receipt_id,
                                                    ),
                                                },
                                            }}
                                            asChild
                                        >
                                            <ActionButton
                                                label="View receipt"
                                                variant="outline"
                                            />
                                        </Link>
                                    )}
                                </View>
                            ))}
                            {!data.items.length && (
                                <Text className="text-muted">
                                    No payments yet. Start from Membership to
                                    request a plan and submit payment.
                                </Text>
                            )}
                            <Pager
                                page={page}
                                lastPage={data.last_page}
                                setPage={setPage}
                            />
                        </>
                    )}
                </QueryBody>
            </Section>
        </MemberScreen>
    );
}
