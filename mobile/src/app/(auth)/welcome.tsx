import { Image } from 'expo-image';
import { Link } from 'expo-router';
import {
    ScrollView,
    StyleSheet,
    Text,
    View,
    useWindowDimensions,
} from 'react-native';
import Animated, { FadeIn, ReduceMotion } from 'react-native-reanimated';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import hero from '../../../assets/brand/hero-768.webp';
import { ActionButton } from '@/components/action-button';
import { BrandLogo } from '@/components/brand-logo';
import { Icon } from '@/components/icon';
import colors from '@/theme/colors.json';

const reveal = FadeIn.duration(260).reduceMotion(ReduceMotion.System);

export default function WelcomeScreen() {
    const { width, height } = useWindowDimensions();
    const insets = useSafeAreaInsets();
    const headlineSize = Math.max(31, Math.min(width * 0.113, 62));

    return (
        <ScrollView
            className="bg-canvas flex-1"
            contentContainerStyle={{
                flexGrow: 1,
                paddingBottom: Math.max(insets.bottom, 14),
            }}
        >
            <View
                className="border-line bg-surface relative border-b"
                style={{ minHeight: Math.max(408, height * 0.6) }}
            >
                <Image
                    source={hero}
                    contentFit="cover"
                    contentPosition={{ left: '70%', top: '50%' }}
                    style={StyleSheet.absoluteFill}
                />
                <View className="absolute inset-0 bg-black/50" />
                <View
                    className="mx-auto w-full max-w-xl flex-1 justify-between px-6 pb-5"
                    style={{ paddingTop: insets.top + 16 }}
                >
                    <BrandLogo height={75} />

                    <Animated.View entering={reveal} className="pt-14 pb-6">
                        <View className="bg-orange mb-4 h-1 w-10" />
                        <Text
                            accessibilityRole="header"
                            className="text-ink font-display"
                            style={{
                                fontSize: headlineSize,
                                lineHeight: headlineSize * 0.96,
                            }}
                        >
                            TRAIN HARD.{'\n'}TRACK PROGRESS.{'\n'}
                            <Text className="text-orange">
                                BECOME STRONGER.
                            </Text>
                        </Text>
                    </Animated.View>

                    <Text className="bg-canvas self-end px-2 py-1 text-xs text-muted">
                        Illustrative gym imagery
                    </Text>
                </View>
            </View>

            <View className="mx-auto w-full max-w-xl flex-1 justify-center gap-4 px-6 py-6">
                <View className="flex-row items-center gap-2">
                    <Icon name="location" size={16} color={colors.orange} />
                    <Text className="text-xs font-bold tracking-wider text-muted uppercase">
                        Malaybalay City, Bukidnon
                    </Text>
                </View>
                <Text className="text-ink font-display text-4xl leading-none">
                    Your JFitness account
                </Text>
                <View className="gap-3">
                    <Link href="/register" asChild>
                        <ActionButton label="Join JFitness" arrow />
                    </Link>
                    <Link href="/login" asChild>
                        <ActionButton label="Sign in" variant="outline" />
                    </Link>
                </View>
            </View>
        </ScrollView>
    );
}
