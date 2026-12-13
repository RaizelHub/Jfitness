import { useMutation, useQueryClient } from '@tanstack/react-query';
import { Link, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Pressable, Text } from 'react-native';
import { ActionButton } from '@/components/action-button';
import {
    Detail,
    errorLabel,
    MemberScreen,
    pesos,
    QueryBody,
    Section,
} from '@/components/member-ui';
import { ApiError } from '@/lib/api';
import {
    createPurchase,
    memberDataKey,
    useMemberQuery,
    type Quote,
    type Purchase,
} from '@/lib/membership-api';

export default function OfferingScreen() {
    const { id } = useLocalSearchParams<{ id: string }>();
    const offeringId = Number(id);
    if (!Number.isSafeInteger(offeringId) || offeringId < 1) {
        return (
            <MemberScreen title="GYM OFFERING" back="/membership">
                <Text className="text-muted">
                    This offering is unavailable.
                </Text>
            </MemberScreen>
        );
    }
    return <OfferingDetails key={offeringId} id={offeringId} />;
}

function OfferingDetails({ id }: { id: number }) {
    const quote = useMemberQuery<Quote>(`/offerings/${id}`);
    const cache = useQueryClient();
    const [purpose, setPurpose] = useState<Purchase['purpose']>();
    const [choice, setChoice] = useState<{ option: string; cents: number }>();
    const submission = useMutation({
        mutationFn: (input: Parameters<typeof createPurchase>[1]) =>
            createPurchase(id, input),
        retry: false,
        onSuccess: () => {
            void cache.invalidateQueries({ queryKey: memberDataKey });
        },
        onError: (error) => {
            if (
                error instanceof ApiError &&
                (error.status === 422 || error.status === 404)
            ) {
                setChoice(undefined);
                void quote.refetch();
            }
        },
    });

    const request = submission.data;
    return (
        <MemberScreen
            title={quote.data?.offering.name ?? 'GYM OFFERING'}
            back="/membership"
            refreshing={quote.isRefetching}
            onRefresh={() => void quote.refetch()}
        >
            {request ? (
                <Section title="Request created">
                    <Detail
                        label="Amount due"
                        value={pesos(request.total_cents)}
                    />
                    <Text className="text-muted">
                        Request #{request.id} is awaiting payment. Gym staff
                        verify submissions before activating memberships.
                    </Text>
                    <Link
                        href={{
                            pathname: '/payments/submit/[purchaseId]',
                            params: { purchaseId: String(request.id) },
                        }}
                        asChild
                    >
                        <ActionButton label="Submit payment" />
                    </Link>
                    <Link href="/membership" asChild>
                        <ActionButton label="View membership requests" variant="outline" />
                    </Link>
                </Section>
            ) : (
                <QueryBody query={quote}>
                    {(data) => {
                        const selectedPurpose = data.can_renew
                            ? purpose
                            : 'purchase';
                        const selectedPrice =
                            choice &&
                            data.prices[choice.option]?.price_cents ===
                                choice.cents
                                ? choice
                                : undefined;
                        const canSubmit =
                            selectedPrice &&
                            selectedPurpose &&
                            !data.pending &&
                            !submission.isPending &&
                            !quote.isFetching &&
                            !quote.error;
                        return (
                            <>
                                {data.offering.description && (
                                    <Text className="text-muted">
                                        {data.offering.description}
                                    </Text>
                                )}
                                <Detail
                                    label="Duration"
                                    value={
                                        data.offering.duration +
                                        ' ' +
                                        (data.offering.duration === 1
                                            ? data.offering.duration_unit.slice(
                                                  0,
                                                  -1,
                                              )
                                            : data.offering.duration_unit)
                                    }
                                />
                                {data.offering.benefits && (
                                    <Text className="text-muted">
                                        {data.offering.benefits}
                                    </Text>
                                )}
                                {data.can_renew && (
                                    <Section title="Request type">
                                        <Choice
                                            selected={purpose === 'renewal'}
                                            label="Renew this plan"
                                            onPress={() =>
                                                setPurpose('renewal')
                                            }
                                        />
                                        <Choice
                                            selected={purpose === 'purchase'}
                                            label="New purchase"
                                            onPress={() =>
                                                setPurpose('purchase')
                                            }
                                        />
                                    </Section>
                                )}
                                <Section title="Eligible prices">
                                    {Object.entries(data.prices).map(
                                        ([option, price]) => (
                                            <Choice
                                                key={option}
                                                selected={
                                                    selectedPrice?.option ===
                                                    option
                                                }
                                                label={
                                                    price.label +
                                                    ' · ' +
                                                    pesos(price.price_cents)
                                                }
                                                onPress={() =>
                                                    setChoice({
                                                        option,
                                                        cents: price.price_cents,
                                                    })
                                                }
                                            />
                                        ),
                                    )}
                                </Section>
                                {data.pending && (
                                    <Text className="text-orange">
                                        A request for this offering is already
                                        awaiting payment.
                                    </Text>
                                )}
                                {submission.error && (
                                    <Text
                                        accessibilityRole="alert"
                                        className="text-orange"
                                    >
                                        {errorLabel(submission.error)}
                                    </Text>
                                )}
                                <ActionButton
                                    label={
                                        submission.isPending
                                            ? 'Submitting request'
                                            : 'Create request'
                                    }
                                    disabled={!canSubmit}
                                    onPress={() => {
                                        if (!canSubmit) return;
                                        submission.mutate({
                                            price_option: selectedPrice.option,
                                            expected_price_cents:
                                                selectedPrice.cents,
                                            purpose: selectedPurpose,
                                        });
                                    }}
                                />
                                <Text className="text-sm text-muted">
                                    Gym staff review payment and activate
                                    memberships after confirmation.
                                </Text>
                            </>
                        );
                    }}
                </QueryBody>
            )}
        </MemberScreen>
    );
}

function Choice({
    selected,
    label,
    onPress,
}: {
    selected: boolean;
    label: string;
    onPress: () => void;
}) {
    return (
        <Pressable
            accessibilityRole="radio"
            accessibilityState={{ checked: selected }}
            onPress={onPress}
            className={
                'min-h-12 justify-center rounded border px-3 py-2 ' +
                (selected ? 'border-orange bg-surface' : 'border-line')
            }
        >
            <Text
                className={
                    selected
                        ? 'text-orange font-bold'
                        : 'text-ink font-semibold'
                }
            >
                {label}
            </Text>
        </Pressable>
    );
}
