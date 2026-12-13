import { Stack } from 'expo-router';
import colors from '@/theme/colors.json';

export default function MemberLayout() {
    return (
        <Stack
            screenOptions={{
                headerShown: false,
                contentStyle: { backgroundColor: colors.canvas },
            }}
        />
    );
}
