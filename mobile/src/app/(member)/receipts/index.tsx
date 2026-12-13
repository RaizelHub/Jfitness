import { Link } from 'expo-router';
import { useState } from 'react';
import { Pressable, Text } from 'react-native';
import {
    dateLabel,
    Detail,
    MemberScreen,
    Pager,
    pesos,
    QueryBody,
    Section,
} from '@/components/member-ui';
import { useMemberPage } from '@/lib/membership-api';
import type { Receipt } from '@/lib/payments-api';

export default function ReceiptsScreen() {
    const [page, setPage] = useState(1);
    const receipts = useMemberPage<Receipt>('/receipts', page);

    return (
        <MemberScreen
            title="RECEIPTS"
            back="/payments/index"
            refreshing={receipts.isRefetching}
            onRefresh={() => void receipts.refetch()}
        >
            <Section title="Confirmed digital receipts">
                <QueryBody query={receipts}>
                    {(data) => (
                        <>
                            {data.items.map((receipt) => (
                                <Link
                                    key={receipt.id}
                                    href={{
                                        pathname: '/receipts/[receiptId]',
                                        params: {
                                            receiptId: String(receipt.id),
                                        },
                                    }}
                                    asChild
                                >
                                    <Pressable className="border-line border-b py-2">
                                        <Detail
                                            label={receipt.number}
                                            value={pesos(receipt.amount_cents)}
                                        />
                                        <Text className="text-muted text-sm">
                                            {receipt.offering.name ?? 'Gym service'}
                                            {' · '}
                                            {dateLabel(receipt.confirmed_at, true)}
                                        </Text>
                                    </Pressable>
                                </Link>
                            ))}
                            {!data.items.length && (
                                <Text className="text-muted">
                                    Receipts appear here after a payment is confirmed by gym staff.
                                </Text>
                            )}
                            <Pager page={page} lastPage={data.last_page} setPage={setPage} />
                        </>
                    )}
                </QueryBody>
            </Section>
        </MemberScreen>
    );
}
