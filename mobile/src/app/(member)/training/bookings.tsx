import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Alert, Text, View } from 'react-native';
import { ActionButton } from '@/components/action-button';
import { dateLabel, Detail, errorLabel, MemberScreen, Pager, QueryBody, Section, statusLabel } from '@/components/member-ui';
import { memberDataKey, useMemberPage } from '@/lib/membership-api';
import { cancelBooking, type PrepaidBalance, type TrainingBooking } from '@/lib/training-api';

export default function TrainingBookingsScreen() {
    const cache = useQueryClient();
    const [bookingsPage, setBookingsPage] = useState(1);
    const [attendancePage, setAttendancePage] = useState(1);
    const [balancesPage, setBalancesPage] = useState(1);
    const bookings = useMemberPage<TrainingBooking>('/training/bookings', bookingsPage);
    const attendance = useMemberPage<TrainingBooking>('/training/attendance', attendancePage);
    const balances = useMemberPage<PrepaidBalance>('/training/prepaid-balances', balancesPage);
    const cancel = useMutation({
        mutationFn: cancelBooking,
        retry: false,
        onSuccess: () => void cache.invalidateQueries({ queryKey: memberDataKey }),
    });
    const queries = [bookings, attendance, balances];

    function confirmCancellation(id: number) {
        Alert.alert('Cancel booking?', 'The server will check the current cancellation policy.', [
            { text: 'Keep booking', style: 'cancel' },
            { text: 'Cancel booking', style: 'destructive', onPress: () => cancel.mutate(id) },
        ]);
    }

    return (
        <MemberScreen title="MY TRAINING" back="/training/index" refreshing={queries.some((query) => query.isRefetching)} onRefresh={() => void Promise.all(queries.map((query) => query.refetch()))}>
            <Section title="Bookings">
                <QueryBody query={bookings}>
                    {(data) => (
                        <>
                            {data.items.map((booking) => (
                                <View key={booking.id} className="border-line gap-2 border-b pb-3">
                                    <Text className="text-ink font-semibold">{booking.session.title}</Text>
                                    <Detail label="When" value={dateLabel(booking.session.starts_at, true)} />
                                    <Detail label="Status" value={statusLabel[booking.status] ?? booking.status} />
                                    {booking.attendance && <Detail label="Attendance" value={booking.attendance.outcome === 'attended' ? 'Attended' : 'Missed'} />}
                                    {booking.can_cancel && <ActionButton label={cancel.isPending ? 'Cancelling' : 'Cancel booking'} variant="outline" disabled={cancel.isPending} onPress={() => confirmCancellation(booking.id)} />}
                                </View>
                            ))}
                            {!data.items.length && <Text className="text-muted">No bookings yet. Browse available sessions.</Text>}
                            <Pager page={bookingsPage} lastPage={data.last_page} setPage={setBookingsPage} />
                        </>
                    )}
                </QueryBody>
                {cancel.error && <Text accessibilityRole="alert" className="text-orange">{errorLabel(cancel.error)}</Text>}
            </Section>

            <Section title="Attendance history">
                <QueryBody query={attendance}>
                    {(data) => (
                        <>
                            {data.items.map((booking) => (
                                <View key={booking.id} className="border-line border-b pb-2">
                                    <Detail label={booking.session.title} value={booking.attendance?.outcome === 'attended' ? 'Attended' : 'Missed'} />
                                    <Text className="text-muted text-sm">{booking.attendance ? dateLabel(booking.attendance.recorded_at, true) : ''}</Text>
                                    {booking.attendance?.credit_deducted && <Text className="text-muted text-sm">Eligible prepaid session used after attendance confirmation.</Text>}
                                </View>
                            ))}
                            {!data.items.length && <Text className="text-muted">No attendance records yet.</Text>}
                            <Pager page={attendancePage} lastPage={data.last_page} setPage={setAttendancePage} />
                        </>
                    )}
                </QueryBody>
            </Section>

            <Section title="Prepaid sessions">
                <QueryBody query={balances}>
                    {(data) => (
                        <>
                            {data.items.map((balance) => (
                                <View key={balance.id} className="border-line border-b pb-2">
                                    <Text className="text-ink font-semibold">{balance.package_name ?? 'Prepaid package'}</Text>
                                    <Detail label="Remaining" value={String(balance.credits_remaining)} />
                                    <Detail label="Held by reservations" value={String(balance.credits_held)} />
                                    <Detail label="Available to reserve" value={String(balance.credits_unreserved)} />
                                    <Detail label="Expires" value={dateLabel(balance.expires_at)} />
                                </View>
                            ))}
                            {!data.items.length && <Text className="text-muted">No prepaid training balances.</Text>}
                            <Pager page={balancesPage} lastPage={data.last_page} setPage={setBalancesPage} />
                            <Text className="text-muted text-sm">Reservations hold eligible credits. The server deducts a credit only once after staff confirm attendance.</Text>
                        </>
                    )}
                </QueryBody>
            </Section>
        </MemberScreen>
    );
}
