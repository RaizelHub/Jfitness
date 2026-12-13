import { Redirect } from 'expo-router';
import { ActivityIndicator, Text, View } from 'react-native';
import { ActionButton } from '@/components/action-button';
import { BrandLogo } from '@/components/brand-logo';
import { useSession } from '@/stores/session';
import colors from '@/theme/colors.json';

export default function IndexScreen() {
    const status = useSession((state) => state.session.status);
    const restore = useSession((state) => state.restore);

    if (status === 'member') {
        return <Redirect href="/dashboard" />;
    }
    if (status === 'guest') {
        return <Redirect href="/welcome" />;
    }

    return (
        <View className="bg-canvas flex-1 items-center justify-center gap-5 px-6">
            <BrandLogo height={104} />
            {status === 'restoring' ? (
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
                </View>
            )}
        </View>
    );
}
