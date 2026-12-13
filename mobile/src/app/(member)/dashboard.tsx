import { Link } from 'expo-router';
import { Pressable, Text, View } from 'react-native';
import { ActionButton } from '@/components/action-button';
import { Icon } from '@/components/icon';
import {
    dateLabel,
    Detail,
    MemberScreen,
    pesos,
    QueryBody,
    requestStatus,
    Section,
    statusLabel,
    TermCard,
} from '@/components/member-ui';
import { useMemberQuery, type Dashboard } from '@/lib/membership-api';
import { useSession } from '@/stores/session';
import colors from '@/theme/colors.json';

const shortcuts = [
    { id: 'qr', icon: 'qr', label: 'QR membership card', href: '/qr-card' },
    { id: 'payments', icon: 'payment', label: 'Payments' },
    { id: 'bookings', icon: 'calendar', label: 'Bookings' },
    { id: 'workouts', icon: 'workout', label: 'Workouts' },
    { id: 'scan', icon: 'scan', label: 'Scan to Learn' },
] as const;

export default function MemberDashboard() {
    const session = useSession((state) => state.session);
    const signOut = useSession((state) => state.signOut);
    const summary = useMemberQuery<Dashboard>('/dashboard');
    if (session.status !== 'member') return null;

    const profile = summary.data?.profile ?? session.profile;
    return (
        <MemberScreen
            title="YOUR DASHBOARD"
            refreshing={summary.isRefetching}
            onRefresh={() => void summary.refetch()}
        >
            <View className="border-orange gap-1 border-l-2 pl-3">
                <Text className="text-ink text-xl font-bold">
                    {profile.name}
                </Text>
                <Text className="text-muted">Member {profile.number}</Text>
                <Text className="text-muted">{profile.email}</Text>
            </View>

            <QueryBody query={summary}>
                {(data) => (
                    <>
                        <TermCard term={data.current_membership} />
                        <Detail
                            label="Prepaid sessions remaining"
                            value={String(data.prepaid_sessions_remaining)}
                        />
                    </>
                )}
            </QueryBody>
            <Link href="/membership" asChild>
                <ActionButton label="Manage membership" arrow />
            </Link>

            <Section title="Quick links">
                <View className="flex-row flex-wrap gap-2">
                    {shortcuts.map(({ id, icon, label }) => (
                        <Link
                            key={id}
                            href={
                                id === 'qr'
                                    ? { pathname: '/qr-card' }
                                    : id === 'payments'
                                      ? '/payments/index'
                                      : id === 'bookings'
                                        ? '/training/index'
                                        : {
                                              pathname: '/coming-soon/[feature]',
                                              params: { feature: id },
                                          }
                            }
                            asChild
                        >
                            <Pressable
                                accessibilityRole="link"
                                accessibilityLabel={
                                    label +
                                    (id === 'payments' || id === 'bookings'
                                        ? ''
                                        : ', coming soon')
                                }
                                className="border-line min-h-16 w-[48%] flex-row items-center gap-2 rounded border px-3 py-2 active:opacity-70"
                            >
                                <Icon
                                    name={icon}
                                    size={21}
                                    color={colors.orange}
                                />
                                <View className="flex-1">
                                    <Text className="text-ink text-sm font-semibold">
                                        {label}
                                    </Text>
                                    {id !== 'payments' && id !== 'bookings' && (
                                        <Text className="text-xs text-muted">
                                            Coming Soon
                                        </Text>
                                    )}
                                </View>
                            </Pressable>
                        </Link>
                    ))}
                </View>
            </Section>

            {summary.data && (
                <>
                    <Section title="Payment status">
                        {summary.data.pending_request && (
                            <Detail
                                label={
                                    summary.data.pending_request
                                        .offering_name ?? 'Open request'
                                }
                                value={
                                    requestStatus(
                                        summary.data.pending_request,
                                    ) +
                                    ' · ' +
                                    pesos(
                                        summary.data.pending_request
                                            .total_cents,
                                    )
                                }
                            />
                        )}
                        {summary.data.latest_payment && (
                            <Detail
                                label="Latest payment"
                                value={
                                    statusLabel[
                                        summary.data.latest_payment.status
                                    ] ?? summary.data.latest_payment.status
                                }
                            />
                        )}
                        {!summary.data.latest_payment &&
                            !summary.data.pending_request && (
                                <Text className="text-muted">
                                    No payments or open requests yet.
                                </Text>
                            )}
                    </Section>
                    <Section title="Upcoming bookings">
                        <Link href="/training/bookings" asChild>
                            <ActionButton label="View bookings and attendance" variant="outline" />
                        </Link>
                        {summary.data.upcoming_bookings.map((booking) => (
                            <Detail
                                key={booking.id}
                                label={booking.title}
                                value={dateLabel(booking.starts_at, true)}
                            />
                        ))}
                        {!summary.data.upcoming_bookings.length && (
                            <Text className="text-muted">
                                No upcoming bookings.
                            </Text>
                        )}
                    </Section>
                    <Section title="Recent gym check-ins">
                        {summary.data.recent_visits.map((visit, index) => (
                            <Text
                                key={visit.checked_in_at + index}
                                className="text-ink"
                            >
                                {dateLabel(visit.checked_in_at, true)}
                            </Text>
                        ))}
                        {!summary.data.recent_visits.length && (
                            <Text className="text-muted">
                                No gym check-ins yet.
                            </Text>
                        )}
                    </Section>
                </>
            )}
            <ActionButton
                label="Sign out"
                variant="outline"
                onPress={() => void signOut()}
            />
        </MemberScreen>
    );
}
