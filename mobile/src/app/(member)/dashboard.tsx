import { ScrollView, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Icon } from '@/components/icon';
import { BrandLogo } from '@/components/brand-logo';
import { useSession } from '@/stores/session';
import colors from '@/theme/colors.json';

export default function MemberDashboard() {
    const session = useSession((state) => state.session);
    if (session.status !== 'member') {
        return null;
    }

    return (
        <SafeAreaView style={{ flex: 1, backgroundColor: colors.canvas }}>
            <ScrollView>
                <View className="mx-auto w-full max-w-xl gap-6 px-6 py-5">
                    <BrandLogo height={62} />
                    <Text
                        accessibilityRole="header"
                        className="text-ink font-display text-6xl leading-[60px]"
                    >
                        MEMBER DASHBOARD
                    </Text>
                    <View className="border-line bg-surface gap-4 rounded border p-5">
                        <Icon name="member" size={26} color={colors.orange} />
                        <View className="gap-1">
                            <Text className="text-ink text-lg font-bold">
                                {session.profile.name}
                            </Text>
                            <Text className="text-sm text-muted">
                                Member number {session.profile.number}
                            </Text>
                        </View>
                    </View>
                    <View className="border-line gap-2 border-t pt-5">
                        <Text
                            accessibilityRole="header"
                            className="text-ink text-lg font-bold"
                        >
                            Membership and activity
                        </Text>
                        <Text className="text-base leading-6 text-muted">
                            Membership tools will be available in a later app
                            update.
                        </Text>
                    </View>
                </View>
            </ScrollView>
        </SafeAreaView>
    );
}
