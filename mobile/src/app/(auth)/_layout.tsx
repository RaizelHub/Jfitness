import { Stack } from 'expo-router';
import colors from '@/theme/colors.json';

export default function AuthLayout() {
    return (
        <Stack
            screenOptions={{
                headerShown: false,
                animation: 'slide_from_right',
                contentStyle: { backgroundColor: colors.canvas },
            }}
        />
    );
}
