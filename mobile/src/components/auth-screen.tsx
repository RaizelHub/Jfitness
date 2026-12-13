import { Image } from 'expo-image';
import { Link, useRouter, type Href } from 'expo-router';
import type { PropsWithChildren, ReactNode } from 'react';
import {
    ActivityIndicator,
    KeyboardAvoidingView,
    Platform,
    Pressable,
    ScrollView,
    Text,
    View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { ActionButton } from '@/components/action-button';
import { BrandLogo } from '@/components/brand-logo';
import { Icon } from '@/components/icon';
import colors from '@/theme/colors.json';
import authPhoto from '../../assets/brand/auth-900.webp';

type AuthProps = PropsWithChildren<{
    title: string;
    description: string;
    action: string;
    backTo?: Href;
    footer?: ReactNode;
    busy?: boolean;
    disabled?: boolean;
    error?: string;
    notice?: string;
    onBack?: () => void;
    onSubmit?: () => void;
}>;

export function AuthScreen({
    title,
    description,
    action,
    backTo = '/welcome',
    footer,
    busy,
    disabled,
    error,
    notice,
    onBack,
    onSubmit,
    children,
}: AuthProps) {
    const router = useRouter();

    return (
        <SafeAreaView style={{ flex: 1, backgroundColor: colors.canvas }}>
            <KeyboardAvoidingView
                className="flex-1"
                behavior={Platform.OS === 'ios' ? 'padding' : undefined}
            >
                <ScrollView
                    keyboardShouldPersistTaps="handled"
                    showsVerticalScrollIndicator={false}
                >
                    <View className="mx-auto w-full max-w-xl px-6 pb-8">
                        <View className="min-h-16 flex-row items-center justify-between py-2">
                            <Pressable
                                accessibilityRole="button"
                                accessibilityState={{ disabled: busy }}
                                className="min-h-12 flex-row items-center gap-1 pr-4 active:opacity-70"
                                disabled={busy}
                                onPress={
                                    onBack ??
                                    (() =>
                                        router.canGoBack()
                                            ? router.back()
                                            : router.replace(backTo))
                                }
                            >
                                <Icon
                                    name="back"
                                    size={21}
                                    color={colors.orange}
                                />
                                <Text className="text-ink text-sm font-semibold">
                                    Back
                                </Text>
                            </Pressable>
                            <BrandLogo height={52} />
                        </View>

                        <Image
                            source={authPhoto}
                            contentFit="cover"
                            contentPosition={{ top: '24%', left: '50%' }}
                            style={{
                                height: 92,
                                width: '100%',
                                backgroundColor: colors.surface,
                            }}
                        />

                        <View className="border-orange mt-5 border-l-2 pl-3">
                            <Text
                                accessibilityRole="header"
                                className="text-ink font-display text-5xl leading-[50px]"
                            >
                                {title}
                            </Text>
                            <Text className="mt-1 text-sm leading-6 text-muted">
                                {description}
                            </Text>
                        </View>

                        <View className="mt-6 gap-4">{children}</View>

                        <View className="mt-6 gap-3">
                            {error ? (
                                <Text
                                    accessibilityRole="alert"
                                    accessibilityLiveRegion="polite"
                                    className="text-orange text-sm"
                                >
                                    {error}
                                </Text>
                            ) : null}
                            {notice ? (
                                <Text
                                    accessibilityLiveRegion="polite"
                                    className="text-ink text-sm"
                                >
                                    {notice}
                                </Text>
                            ) : null}
                            {onSubmit ? (
                                <ActionButton
                                    label={busy ? 'Please wait' : action}
                                    disabled={busy || disabled}
                                    arrow={!busy}
                                    onPress={onSubmit}
                                />
                            ) : null}
                            {busy ? (
                                <ActivityIndicator
                                    color={colors.orange}
                                    accessibilityLabel="Request in progress"
                                />
                            ) : null}
                        </View>
                        {footer && (
                            <View className="border-line mt-5 items-center border-t pt-4">
                                {footer}
                            </View>
                        )}
                    </View>
                </ScrollView>
            </KeyboardAvoidingView>
        </SafeAreaView>
    );
}

export function AuthLink({
    href,
    children,
}: PropsWithChildren<{ href: Href }>) {
    return (
        <Link href={href} asChild>
            <Pressable
                accessibilityRole="link"
                className="min-h-11 justify-center active:opacity-70"
            >
                <Text className="text-orange text-sm font-bold underline">
                    {children}
                </Text>
            </Pressable>
        </Link>
    );
}
