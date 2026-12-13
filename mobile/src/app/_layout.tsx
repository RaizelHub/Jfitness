import '../../global.css';

import { QueryClientProvider } from '@tanstack/react-query';
import { useFonts } from 'expo-font';
import { Stack } from 'expo-router';
import * as SplashScreen from 'expo-splash-screen';
import { StatusBar } from 'expo-status-bar';
import { useEffect } from 'react';
import displayFont from '../../assets/fonts/BarlowCondensed-ExtraBold.ttf';
import { queryClient } from '@/lib/query-client';
import { useSession } from '@/stores/session';
import colors from '@/theme/colors.json';

void SplashScreen.preventAutoHideAsync().catch(() => {});

export default function RootLayout() {
    const [fontsReady, fontError] = useFonts({
        BarlowCondensedExtraBold: displayFont,
    });
    const status = useSession((state) => state.session.status);
    const restore = useSession((state) => state.restore);

    useEffect(() => {
        void restore();
    }, [restore]);

    useEffect(() => {
        if (fontsReady || fontError) {
            void SplashScreen.hideAsync().catch(() => {});
        }
    }, [fontsReady, fontError]);

    if (!fontsReady && !fontError) {
        return null;
    }

    return (
        <QueryClientProvider client={queryClient}>
            <StatusBar style="light" />
            <Stack
                screenOptions={{
                    headerShown: false,
                    contentStyle: { backgroundColor: colors.canvas },
                }}
            >
                <Stack.Screen name="index" />
                <Stack.Protected guard={status === 'guest'}>
                    <Stack.Screen name="(auth)" />
                </Stack.Protected>
                <Stack.Protected guard={status === 'member'}>
                    <Stack.Screen name="(member)" />
                </Stack.Protected>
            </Stack>
        </QueryClientProvider>
    );
}
