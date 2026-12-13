import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { Text, View } from 'react-native';
import { ActionButton } from '@/components/action-button';
import { dateLabel, Detail, errorLabel, MemberScreen, pesos, QueryBody, Section } from '@/components/member-ui';
import { memberDataKey, useMemberQuery } from '@/lib/membership-api';
import { reserveSession, type TrainingBooking, type TrainingSession } from '@/lib/training-api';

type SessionDetails = { session: TrainingSession; booking_id: number | null; can_reserve: boolean };

export default function TrainingSessionScreen() {
    const { sessionId: rawId } = useLocalSearchParams<{ sessionId: string }>();
    const id = Number(rawId);
    if (!Number.isSafeInteger(id) || id < 1) {
        return <MemberScreen title="TRAINING SESSION" back="/training/index"><Text className="text-muted">This session is unavailable.</Text></MemberScreen>;
    }
    return <SessionDetailsScreen key={id} id={id} />;
}

function SessionDetailsScreen({ id }: { id: number }) {
    const router = useRouter();
    const cache = useQueryClient();
    const detail = useMemberQuery<SessionDetails>(`/training/sessions/${id}`);
    const reserve = useMutation<TrainingBooking | undefined, Error>({
        mutationFn: () => reserveSession(id),
        retry: false,
        onSuccess: async () => {
            await cache.invalidateQueries({ queryKey: memberDataKey });
            router.replace('/training/bookings');
        },
    });

    return (
        <MemberScreen title={detail.data?.session.title ?? 'TRAINING SESSION'} back="/training/index" refreshing={detail.isRefetching} onRefresh={() => void detail.refetch()}>
            <QueryBody query={detail}>
                {(data) => (
                    <>
                        <Section title={data.session.service.name}>
                            <Detail label="Starts" value={dateLabel(data.session.starts_at, true)} />
                            <Detail label="Ends" value={dateLabel(data.session.ends_at, true)} />
                            <Detail label="Available spots" value={String(data.session.spots_remaining)} />
                            <Detail label="Fee" value={pesos(data.session.fee_cents)} />
                            {data.session.venue && <Detail label="Venue" value={data.session.venue} />}
                            {data.session.equipment && <Detail label="Equipment" value={data.session.equipment} />}
                            {data.booking_id ? (
                                <Text className="text-orange font-semibold">You already have a reservation for this session.</Text>
                            ) : (
                                <ActionButton label={reserve.isPending ? 'Reserving' : 'Reserve session'} disabled={!data.can_reserve || data.session.spots_remaining < 1 || reserve.isPending} onPress={() => reserve.mutate()} />
                            )}
                            {reserve.error && <Text accessibilityRole="alert" className="text-orange">{errorLabel(reserve.error)}</Text>}
                            {!data.can_reserve && !data.booking_id && <Text className="text-muted">This session is full or your account is not eligible to reserve it.</Text>}
                        </Section>
                        <View className="border-line rounded border p-3">
                            <Text className="text-muted text-sm">A reservation does not authorize gym entry or deduct prepaid sessions. Staff record attendance separately.</Text>
                        </View>
                    </>
                )}
            </QueryBody>
        </MemberScreen>
    );
}
