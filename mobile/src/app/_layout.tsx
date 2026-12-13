import '../../global.css';

import { focusManager, QueryClientProvider } from '@tanstack/react-query';
import { useFonts } from 'expo-font';
import { Stack } from 'expo-router';
import * as SplashScreen from 'expo-splash-screen';
import { StatusBar } from 'expo-status-bar';
import { useEffect } from 'react';
import { AppState } from 'react-native';
import displayFont from '../../assets/fonts/BarlowCondensed-ExtraBold.ttf';
import { queryClient } from '@/lib/query-client';
import { useSession } from '@/stores/session';
import colors from '@/theme/colors.json';

void SplashScreen.preventAutoHideAsync().catch(() => {});

export const unstable_settings = { anchor: 'index' };

export default function RootLayout() {
    const [fontsReady, fontError] = useFonts({
        BarlowCondensedExtraBold: displayFont,
    });
    const status = useSession((state) => state.session.status);
    const expiresAt = useSession((state) =>
        'expiresAt' in state.session ? state.session.expiresAt : undefined,
    );
    const restore = useSession((state) => state.restore);

    useEffect(() => {
        void restore();
        const subscription = AppState.addEventListener('change', (state) => {
            focusManager.setFocused(state === 'active');
            const current = useSession.getState().session.status;
            if (
                state === 'active' &&
                (current === 'member' || current === 'verification')
            )
                void restore();
        });
        return () => subscription.remove();
    }, [restore]);

    useEffect(() => {
        if (!expiresAt) return;
        let timer: ReturnType<typeof setTimeout>;
        function schedule(expiry: number) {
            const remaining = expiry - Date.now();
            if (remaining <= 0) {
                void restore();
                return;
            }
            timer = setTimeout(
                () => schedule(expiry),
                Math.min(remaining, 2_147_483_647),
            );
        }
        schedule(Date.parse(expiresAt));
        return () => clearTimeout(timer);
    }, [expiresAt, restore]);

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
                <Stack.Screen name="reset-password" />
                <Stack.Protected guard={status === 'verification'}>
                    <Stack.Screen name="(verification)" />
                </Stack.Protected>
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
