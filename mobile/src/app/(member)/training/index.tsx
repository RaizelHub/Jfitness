import { Link } from 'expo-router';
import { useState } from 'react';
import { Pressable, Text, View } from 'react-native';
import { Icon } from '@/components/icon';
import {
    dateLabel,
    MemberScreen,
    Pager,
    pesos,
    QueryBody,
    Section,
} from '@/components/member-ui';
import { useMemberPage } from '@/lib/membership-api';
import type { TrainingSession } from '@/lib/training-api';
import colors from '@/theme/colors.json';

export default function TrainingScheduleScreen() {
    const [page, setPage] = useState(1);
    const sessions = useMemberPage<TrainingSession>('/training/sessions', page);

    return (
        <MemberScreen
            title="TRAINING SCHEDULE"
            back="/dashboard"
            refreshing={sessions.isRefetching}
            onRefresh={() => void sessions.refetch()}
        >
            <Link href="/training/bookings" asChild>
                <Pressable className="min-h-14 justify-center">
                    <Text className="text-orange font-semibold">My bookings, attendance & prepaid sessions →</Text>
                </Pressable>
            </Link>
            <Section title="Available sessions">
                <QueryBody query={sessions}>
                    {(data) => (
                        <>
                            {data.items.map((session) => (
                                <Link
                                    key={session.id}
                                    href={{
                                        pathname: '/training/[sessionId]',
                                        params: { sessionId: String(session.id) },
                                    }}
                                    asChild
                                >
                                    <Pressable className="border-line min-h-16 flex-row items-center gap-3 border-b py-3 active:opacity-70">
                                        <View className="flex-1 gap-1">
                                            <Text className="text-ink font-semibold">{session.title}</Text>
                                            <Text className="text-muted text-sm">{session.service.name} · {dateLabel(session.starts_at, true)}</Text>
                                            <Text className="text-muted text-sm">{session.spots_remaining} {session.spots_remaining === 1 ? 'spot' : 'spots'} remaining · {pesos(session.fee_cents)}</Text>
                                        </View>
                                        <Icon name="arrow" size={20} color={colors.orange} />
                                    </Pressable>
                                </Link>
                            ))}
                            {!data.items.length && <Text className="text-muted">No open upcoming sessions are available.</Text>}
                            <Pager page={page} lastPage={data.last_page} setPage={setPage} />
                        </>
                    )}
                </QueryBody>
            </Section>
        </MemberScreen>
    );
}
