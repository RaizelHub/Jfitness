import { useLocalSearchParams } from 'expo-router';
import { Text } from 'react-native';
import { MemberScreen } from '@/components/member-ui';

const titles: Record<string, string> = {
    qr: 'QR MEMBERSHIP CARD',
    payments: 'PAYMENTS',
    bookings: 'BOOKINGS',
    workouts: 'WORKOUTS',
    scan: 'SCAN TO LEARN',
};

export default function ComingSoonScreen() {
    const { feature } = useLocalSearchParams<{ feature: string }>();
    return (
        <MemberScreen
            title={titles[feature] ?? 'MEMBER FEATURES'}
            back="/dashboard"
        >
            <Text className="text-orange text-lg font-bold">Coming Soon</Text>
            <Text className="text-muted">
                This feature will be available in a future app update.
            </Text>
        </MemberScreen>
    );
}
