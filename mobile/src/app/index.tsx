import { useFocusEffect, useRouter } from 'expo-router';
import { useCallback } from 'react';
import { ActivityIndicator, Text, View } from 'react-native';
import { ActionButton } from '@/components/action-button';
import { BrandLogo } from '@/components/brand-logo';
import { useSession } from '@/stores/session';
import colors from '@/theme/colors.json';

export default function IndexScreen() {
    const session = useSession((state) => state.session);
    const { status } = session;
    const router = useRouter();
    const restore = useSession((state) => state.restore);
    const signOut = useSession((state) => state.signOut);

    const destination =
        status === 'member'
            ? '/dashboard'
            : status === 'verification'
              ? '/verify-email'
              : status === 'guest'
                ? session.signIn
                    ? '/login'
                    : '/welcome'
                : undefined;
    useFocusEffect(
        useCallback(() => {
            if (destination) router.navigate(destination);
        }, [destination, router]),
    );

    return (
        <View className="bg-canvas flex-1 items-center justify-center gap-5 px-6">
            <BrandLogo height={104} />
            {status !== 'unavailable' ? (
                <ActivityIndicator
                    accessibilityLabel="Loading JFitness"
                    color={colors.orange}
                />
            ) : (
                <View className="w-full max-w-xs gap-3">
                    <Text
                        accessibilityRole="header"
                        className="text-ink text-center text-xl font-bold"
                    >
                        Your session is unavailable
                    </Text>
                    <Text className="text-center text-base text-muted">
                        Check your connection and try again.
                    </Text>
                    <ActionButton
                        label="Try again"
                        onPress={() => void restore()}
                    />
                    <ActionButton
                        label="Clear session"
                        variant="outline"
                        onPress={() => void signOut()}
                    />
                </View>
            )}
        </View>
    );
}
