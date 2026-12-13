import { useState } from 'react';
import { Modal, Text, useWindowDimensions, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { SvgXml } from 'react-native-svg';
import { ActionButton } from '@/components/action-button';
import { BrandLogo } from '@/components/brand-logo';
import {
    dateLabel,
    MemberScreen,
    Pager,
    QueryBody,
    Section,
    TermCard,
} from '@/components/member-ui';
import { useMemberPage } from '@/lib/membership-api';
import { useQrBrightness } from '@/lib/qr-brightness';
import { useQrCard } from '@/lib/qr-card';

type Visit = { id: number; checked_in_at: string; business_date: string };

export default function QrCardScreen() {
    const card = useQrCard();
    const [page, setPage] = useState(1);
    const visits = useMemberPage<Visit>('/visits', page);
    const [presenting, setPresenting] = useState(false);
    const fullScreen = presenting && Boolean(card.image);
    const window = useWindowDimensions();
    useQrBrightness(fullScreen);

    return (
        <MemberScreen
            title="MEMBERSHIP CARD"
            back="/dashboard"
            refreshing={card.isRefetching || visits.isRefetching}
            onRefresh={() =>
                void Promise.all([card.refetch(), visits.refetch()])
            }
        >
            <QueryBody query={card}>
                {({ card: details }) => (
                    <>
                        <View className="items-center gap-3">
                            <BrandLogo height={52} />
                            <View className="border-orange w-full gap-1 border-l-2 pl-3">
                                <Text className="text-ink text-xl font-bold">
                                    {details.profile.name}
                                </Text>
                                <Text className="text-muted">
                                    Member {details.profile.number}
                                </Text>
                            </View>
                        </View>
                        <TermCard term={details.membership} />
                        {card.image ? (
                            <View className="gap-3">
                                <QrImage
                                    image={card.image}
                                    size={Math.min(254, window.width - 64)}
                                />
                                <Text
                                    accessibilityLiveRegion="polite"
                                    className={
                                        card.offline
                                            ? 'text-orange text-sm'
                                            : 'text-sm text-muted'
                                    }
                                >
                                    {card.offline
                                        ? 'Offline copy. The front desk must verify entry online.'
                                        : 'Show this code at the front desk. Staff verify entry online.'}
                                </Text>
                                <ActionButton
                                    label="Show full-screen QR"
                                    onPress={() => setPresenting(true)}
                                />
                            </View>
                        ) : (
                            <Text className="text-muted">
                                {details.image_path
                                    ? 'Refresh online to display the QR code.'
                                    : 'Your QR card is unavailable. Ask the front desk for help.'}
                            </Text>
                        )}
                    </>
                )}
            </QueryBody>
            <Section title="Gym visit history">
                <QueryBody query={visits}>
                    {({ items, last_page }) => (
                        <>
                            {items.map((visit) => (
                                <Text
                                    key={visit.id}
                                    className="border-line text-ink border-b py-2"
                                >
                                    {dateLabel(visit.checked_in_at, true)}
                                </Text>
                            ))}
                            {!items.length && (
                                <Text className="text-muted">
                                    No check-ins on this page.
                                </Text>
                            )}
                            <Pager
                                page={page}
                                lastPage={last_page}
                                setPage={setPage}
                            />
                        </>
                    )}
                </QueryBody>
            </Section>

            {fullScreen && card.image && (
                <Modal
                    animationType="fade"
                    onRequestClose={() => setPresenting(false)}
                >
                    <SafeAreaView className="bg-canvas flex-1 justify-between px-5 py-4">
                        <View className="items-center">
                            <BrandLogo height={48} />
                            <Text className="text-ink mt-1 text-center text-base font-semibold">
                                {card.data?.card.profile.number}
                            </Text>
                        </View>
                        <QrImage
                            image={card.image}
                            size={Math.min(
                                420,
                                window.width - 64,
                                window.height / 2,
                            )}
                        />
                        <View className="gap-3">
                            <Text
                                accessibilityLiveRegion="polite"
                                className="text-center text-sm text-muted"
                            >
                                {card.offline
                                    ? 'Offline copy. Staff verify entry online.'
                                    : 'Staff verify entry online.'}
                            </Text>
                            <ActionButton
                                label="Close full-screen QR"
                                variant="outline"
                                onPress={() => setPresenting(false)}
                            />
                        </View>
                    </SafeAreaView>
                </Modal>
            )}
        </MemberScreen>
    );
}

function QrImage({ image, size }: { image: string; size: number }) {
    return (
        <View
            accessible
            accessibilityRole="image"
            accessibilityLabel="Scannable JFitness membership QR code"
            className="self-center bg-white p-2"
        >
            <SvgXml xml={image} width={size} height={size} />
        </View>
    );
}
