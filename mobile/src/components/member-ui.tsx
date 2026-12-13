import { useRouter, type Href } from 'expo-router';
import type { PropsWithChildren, ReactNode } from 'react';
import {
    Pressable,
    RefreshControl,
    ScrollView,
    Text,
    View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { ActionButton } from '@/components/action-button';
import { BrandLogo } from '@/components/brand-logo';
import { Icon } from '@/components/icon';
import { ApiError } from '@/lib/api';
import type { Purchase, Term } from '@/lib/membership-api';
import colors from '@/theme/colors.json';

const businessDate = new Intl.DateTimeFormat('en-PH', {
    timeZone: 'Asia/Manila',
    dateStyle: 'medium',
});
const businessTime = new Intl.DateTimeFormat('en-PH', {
    timeZone: 'Asia/Manila',
    dateStyle: 'medium',
    timeStyle: 'short',
});
const peso = new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    minimumFractionDigits: 0,
});

export function dateLabel(timestamp: string, includeTime = false) {
    return (includeTime ? businessTime : businessDate).format(
        new Date(timestamp),
    );
}

export function pesos(cents: number) {
    return peso.format(cents / 100);
}

export const statusLabel: Record<string, string> = {
    active: 'Active',
    expired: 'Expired',
    upcoming: 'Starts soon',
    pending_payment: 'Awaiting payment',
    pending: 'Pending review',
    reserved: 'Reserved',
    confirmed: 'Confirmed',
    paid: 'Paid',
    rejected: 'Rejected',
    cancelled: 'Cancelled',
};

export function requestStatus(request: Purchase) {
    if (request.status === 'pending_payment') {
        if (request.latest_payment_status === 'pending')
            return 'Payment pending review';
        if (request.latest_payment_status === 'rejected')
            return 'Payment rejected';
    }
    return statusLabel[request.status] ?? request.status;
}

export function MemberScreen({
    title,
    back,
    refreshing,
    onRefresh,
    children,
}: PropsWithChildren<{
    title: string;
    back?: Href;
    refreshing?: boolean;
    onRefresh?: () => void;
}>) {
    const router = useRouter();
    return (
        <SafeAreaView className="bg-canvas flex-1">
            <View className="mx-auto w-full max-w-2xl flex-row items-center justify-between px-5 pt-1 pb-2">
                {back ? (
                    <Pressable
                        accessibilityLabel="Back"
                        accessibilityRole="button"
                        onPress={() => router.dismissTo(back)}
                        className="min-h-12 min-w-12 justify-center"
                    >
                        <Icon name="back" size={25} color={colors.orange} />
                    </Pressable>
                ) : (
                    <BrandLogo height={48} />
                )}
                <Text className="text-sm font-semibold text-muted">
                    MEMBER APP
                </Text>
            </View>
            <ScrollView
                contentContainerStyle={{ flexGrow: 1 }}
                refreshControl={
                    onRefresh ? (
                        <RefreshControl
                            refreshing={Boolean(refreshing)}
                            tintColor={colors.orange}
                            colors={[colors.orange]}
                            onRefresh={onRefresh}
                        />
                    ) : undefined
                }
            >
                <View className="mx-auto w-full max-w-2xl gap-5 px-5 pt-2 pb-9">
                    <Text
                        accessibilityRole="header"
                        className="text-ink font-display text-5xl leading-tight"
                    >
                        {title}
                    </Text>
                    {children}
                </View>
            </ScrollView>
        </SafeAreaView>
    );
}

export function Section({
    title,
    children,
}: PropsWithChildren<{ title: string }>) {
    return (
        <View className="border-line gap-3 border-t pt-4">
            <Text
                accessibilityRole="header"
                className="text-ink text-lg font-bold"
            >
                {title}
            </Text>
            {children}
        </View>
    );
}

export function Detail({ label, value }: { label: string; value: string }) {
    return (
        <View className="flex-row items-center justify-between gap-4 py-1">
            <Text className="flex-1 text-sm text-muted">{label}</Text>
            <Text className="text-ink flex-1 text-right text-sm font-semibold">
                {value}
            </Text>
        </View>
    );
}

export function TermCard({ term }: { term: Term | null }) {
    return (
        <View className="border-line bg-surface gap-2 rounded-lg border p-4">
            <Text className="text-orange text-sm font-bold">
                {term ? statusLabel[term.status] : 'No membership'}
            </Text>
            <Text className="text-ink text-xl font-bold">
                {term?.name ?? 'Find a gym plan'}
            </Text>
            {term && (
                <>
                    <Detail
                        label="Effective"
                        value={dateLabel(term.starts_at)}
                    />
                    <Detail
                        label="Expires"
                        value={dateLabel(term.expires_at)}
                    />
                    {term.remaining_days !== null && (
                        <Detail
                            label="Days remaining"
                            value={String(term.remaining_days)}
                        />
                    )}
                    {term.status === 'active' &&
                        term.remaining_days !== null &&
                        term.remaining_days <= 7 && (
                            <Text className="text-orange text-sm">
                                Your membership expires soon.
                            </Text>
                        )}
                </>
            )}
        </View>
    );
}

export function QueryBody<T>({
    query,
    children,
}: {
    query: {
        data?: T;
        isPending: boolean;
        error: Error | null;
        refetch: () => unknown;
    };
    children: (data: T) => ReactNode;
}) {
    return (
        <>
            {query.error && (
                <View className="border-line gap-2 rounded border p-3">
                    <Text accessibilityRole="alert" className="text-orange">
                        {errorLabel(query.error)}
                    </Text>
                    <ActionButton
                        label="Try again"
                        variant="outline"
                        onPress={() => void query.refetch()}
                    />
                </View>
            )}
            {query.isPending && (
                <View
                    accessible
                    accessibilityLabel="Loading"
                    className="gap-3 py-2"
                >
                    <View className="bg-surface h-8 w-3/5 rounded" />
                    <View className="bg-surface h-16 w-full rounded" />
                </View>
            )}
            {query.data !== undefined ? children(query.data) : null}
        </>
    );
}

export function Pager({
    page,
    lastPage,
    setPage,
}: {
    page: number;
    lastPage: number;
    setPage: (page: number) => void;
}) {
    if (lastPage < 2 && page === 1) return null;
    return (
        <View className="flex-row items-center justify-between gap-2">
            <ActionButton
                label="Previous"
                variant="outline"
                disabled={page === 1}
                onPress={() => setPage(page - 1)}
            />
            <Text className="text-muted">
                {page} / {lastPage}
            </Text>
            <ActionButton
                label="Next"
                variant="outline"
                disabled={page >= lastPage}
                onPress={() => setPage(page + 1)}
            />
        </View>
    );
}

export function errorLabel(error: Error) {
    return error instanceof ApiError
        ? (Object.values(error.fields ?? {}).flat()[0] ?? error.message)
        : 'JFitness could not load this information. Try again.';
}
