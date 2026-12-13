import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useLocalSearchParams, useRouter } from 'expo-router';
import * as ImagePicker from 'expo-image-picker';
import { useState } from 'react';
import { Image, Pressable, Text, TextInput, View } from 'react-native';
import { ActionButton } from '@/components/action-button';
import { errorLabel, MemberScreen, pesos, QueryBody, Section } from '@/components/member-ui';
import { ApiError, requestJson, requestPage } from '@/lib/api';
import {
    memberDataKey,
    useMemberData,
} from '@/lib/membership-api';
import { submitPayment, type PaymentMethod } from '@/lib/payments-api';
import colors from '@/theme/colors.json';

type Purchase = {
    id: number;
    offering_name: string | null;
    total_cents: number;
    purpose: 'purchase' | 'renewal';
    status: string;
    latest_payment_status?: string | null;
};

export default function SubmitPaymentScreen() {
    const { purchaseId: rawId } = useLocalSearchParams<{
        purchaseId: string;
    }>();
    const purchaseId = Number(rawId);
    if (!Number.isSafeInteger(purchaseId) || purchaseId < 1) {
        return (
            <MemberScreen title="SUBMIT PAYMENT" back="/payments/index">
                <Text className="text-muted">This payment request is unavailable.</Text>
            </MemberScreen>
        );
    }
    return <PaymentForm key={purchaseId} purchaseId={purchaseId} />;
}

function PaymentForm({ purchaseId }: { purchaseId: number }) {
    const router = useRouter();
    const cache = useQueryClient();
    const [methodId, setMethodId] = useState<number>();
    const [reference, setReference] = useState('');
    const [evidence, setEvidence] = useState<ImagePicker.ImagePickerAsset>();
    const [pickerError, setPickerError] = useState('');
    const methods = useMemberData('/payment-methods', async (bearer) => {
        const response = await requestJson<{ methods: PaymentMethod[] }>(
            '/payment-methods',
            { bearer },
        );
        if (!response) throw new ApiError(200, 'invalid_response', 'Payment methods are unavailable.');
        return response.methods;
    });
    const requestPath = '/membership/requests?per_page=50&page=1' as const;
    const requests = useMemberData<{
        items: Purchase[];
        current_page: number;
        last_page: number;
    }>(requestPath, (bearer) =>
        requestPage<Purchase>(requestPath, bearer),
    );
    const payment = useMutation({
        mutationFn: () => {
            if (!methodId) throw new ApiError(422, 'method_required', 'Choose a payment method.');
            return submitPayment(purchaseId, methodId, reference, evidence);
        },
        retry: false,
        onSuccess: async () => {
            await cache.invalidateQueries({ queryKey: memberDataKey });
            router.replace('/payments/index');
        },
    });
    const purchase = requests.data?.items.find((item) => item.id === purchaseId);
    const selectedMethod = methods.data?.find((item) => item.id === methodId);
    const canSubmit = Boolean(
        purchase &&
            purchase.status === 'pending_payment' &&
            purchase.latest_payment_status !== 'pending' &&
            selectedMethod &&
            (!selectedMethod.requires_reference || reference.trim()) &&
            (!selectedMethod.requires_evidence || evidence) &&
            !payment.isPending,
    );

    async function chooseEvidence() {
        setPickerError('');
        try {
            const result = await ImagePicker.launchImageLibraryAsync({
                mediaTypes: ['images'],
                allowsEditing: false,
                quality: 0.9,
                selectionLimit: 1,
            });
            if (result.canceled) return;
            const selected = result.assets[0];
            if (!selected) return;
            if (selected.fileSize && selected.fileSize > 5 * 1024 * 1024) {
                setPickerError('Choose an image no larger than 5 MiB.');
                return;
            }
            setEvidence(selected);
        } catch {
            setPickerError('The image picker is unavailable. Try again.');
        }
    }

    return (
        <MemberScreen title="SUBMIT PAYMENT" back="/payments/index">
            <QueryBody query={requests}>
                {() =>
                    purchase ? (
                        <View className="border-line bg-surface gap-2 rounded-lg border p-4">
                            <Text className="text-ink text-lg font-bold">
                                {purchase.offering_name ?? 'Membership request'}
                            </Text>
                            <Text className="text-muted">
                                {purchase.purpose === 'renewal' ? 'Renewal' : 'Purchase'} · Request #{purchase.id}
                            </Text>
                            <Text className="text-orange text-xl font-bold">
                                {pesos(purchase.total_cents)}
                            </Text>
                        </View>
                    ) : (
                        <Text className="text-muted">
                            This request is not available for payment. Refresh Membership to see current requests.
                        </Text>
                    )
                }
            </QueryBody>

            <Section title="Payment method">
                <QueryBody query={methods}>
                    {(available) => (
                        <>
                            {available.map((method) => (
                                <Pressable
                                    key={method.id}
                                    accessibilityRole="radio"
                                    accessibilityState={{ checked: methodId === method.id }}
                                    onPress={() => setMethodId(method.id)}
                                    className={'min-h-14 justify-center rounded border px-3 py-2 ' + (methodId === method.id ? 'border-orange bg-surface' : 'border-line')}
                                >
                                    <Text className={methodId === method.id ? 'text-orange font-bold' : 'text-ink font-semibold'}>
                                        {method.name}
                                    </Text>
                                    {method.instructions && <Text className="text-muted text-sm">{method.instructions}</Text>}
                                </Pressable>
                            ))}
                            {!available.length && <Text className="text-muted">No online payment methods are available. Ask the front desk.</Text>}
                        </>
                    )}
                </QueryBody>
            </Section>

            {selectedMethod?.requires_reference && (
                <View className="gap-2">
                    <Text className="text-ink text-sm font-semibold">Payment reference</Text>
                    <TextInput
                        accessibilityLabel="Payment reference"
                        autoCapitalize="characters"
                        autoCorrect={false}
                        className="border-field bg-surface text-ink min-h-14 rounded border px-4 text-base"
                        maxLength={100}
                        onChangeText={setReference}
                        placeholder="Enter the reference provided by your payment provider"
                        placeholderTextColor={colors.muted}
                        value={reference}
                    />
                </View>
            )}

            {selectedMethod && (
                <Section title="Payment evidence">
                    <Text className="text-muted text-sm">
                        {selectedMethod.requires_evidence ? 'Attach a receipt image for staff review.' : 'Attach an image if you have proof of payment.'} JPEG, PNG, or WebP, up to 5 MiB.
                    </Text>
                    <ActionButton label={evidence ? 'Choose a different image' : 'Choose image'} variant="outline" onPress={() => void chooseEvidence()} />
                    {evidence && <Image source={{ uri: evidence.uri }} resizeMode="contain" accessibilityLabel="Selected payment evidence preview" className="h-64 w-full rounded" />}
                    {pickerError ? <Text accessibilityRole="alert" className="text-orange">{pickerError}</Text> : null}
                </Section>
            )}

            {payment.error && <Text accessibilityRole="alert" className="text-orange">{errorLabel(payment.error)}</Text>}
            <ActionButton
                label={payment.isPending ? 'Submitting for review' : 'Submit payment for review'}
                disabled={!canSubmit}
                onPress={() => payment.mutate()}
            />
            <Text className="text-muted text-sm">
                Payment remains pending until gym staff verify it. Membership is not activated by this submission.
            </Text>
        </MemberScreen>
    );
}
