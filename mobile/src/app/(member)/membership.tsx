import { Link } from 'expo-router';
import { useState } from 'react';
import { Pressable, Text, View } from 'react-native';
import { ActionButton } from '@/components/action-button';
import { Icon } from '@/components/icon';
import {
    dateLabel,
    Detail,
    MemberScreen,
    Pager,
    pesos,
    QueryBody,
    requestStatus,
    Section,
    statusLabel,
    TermCard,
} from '@/components/member-ui';
import {
    useMemberPage,
    useMemberQuery,
    type Membership,
    type Offering,
    type Purchase,
    type Rates,
    type Term,
} from '@/lib/membership-api';
import colors from '@/theme/colors.json';

export default function MembershipScreen() {
    const [historyPage, setHistoryPage] = useState(1);
    const [offeringsPage, setOfferingsPage] = useState(1);
    const [requestsPage, setRequestsPage] = useState(1);
    const membership = useMemberQuery<Membership>('/membership');
    const rates = useMemberQuery<Rates>('/gym-rates');
    const history = useMemberPage<Term & { id: number }>(
        '/membership/history',
        historyPage,
    );
    const offerings = useMemberPage<Offering>('/offerings', offeringsPage);
    const requests = useMemberPage<Purchase>(
        '/membership/requests',
        requestsPage,
    );
    const queries = [membership, rates, history, offerings, requests];

    return (
        <MemberScreen
            title="MEMBERSHIP"
            back="/dashboard"
            refreshing={queries.some((query) => query.isRefetching)}
            onRefresh={() =>
                void Promise.all(queries.map((query) => query.refetch()))
            }
        >
            <Link href="/payments/index" asChild>
                <ActionButton label="Payment history and receipts" variant="outline" />
            </Link>
            <QueryBody query={membership}>
                {(data) => (
                    <>
                        <TermCard term={data.current_membership} />
                        {data.active_passes.length > 0 && (
                            <Section title="Active passes">
                                {data.active_passes.map((pass) => (
                                    <Detail
                                        key={pass.id}
                                        label={pass.name}
                                        value={
                                            'Until ' +
                                            dateLabel(pass.expires_at)
                                        }
                                    />
                                ))}
                            </Section>
                        )}
                    </>
                )}
            </QueryBody>

            <Section title="Purchase or renew">
                <QueryBody query={offerings}>
                    {(data) => (
                        <>
                            {data.items.map((offering) => (
                                <Link
                                    key={offering.id}
                                    href={{
                                        pathname: '/offerings/[id]',
                                        params: { id: String(offering.id) },
                                    }}
                                    asChild
                                >
                                    <Pressable
                                        accessibilityRole="link"
                                        className="border-line min-h-14 flex-row items-center gap-3 border-b py-3 active:opacity-70"
                                    >
                                        <View className="flex-1">
                                            <Text className="text-ink font-semibold">
                                                {offering.name}
                                            </Text>
                                            <Text className="text-muted">
                                                {pesos(
                                                    offering.base_price_cents,
                                                )}{' '}
                                                base price
                                            </Text>
                                        </View>
                                        <Icon
                                            name="arrow"
                                            size={20}
                                            color={colors.orange}
                                        />
                                    </Pressable>
                                </Link>
                            ))}
                            {!data.items.length && (
                                <Text className="text-muted">
                                    No offerings on this page.
                                </Text>
                            )}
                            <Pager
                                page={offeringsPage}
                                lastPage={data.last_page}
                                setPage={setOfferingsPage}
                            />
                        </>
                    )}
                </QueryBody>
            </Section>

            <Section title="Purchase and renewal requests">
                <QueryBody query={requests}>
                    {(data) => (
                        <>
                            {data.items.map((request) => (
                                <View key={request.id} className="gap-2 border-b border-line pb-3">
                                    <Detail
                                        label={request.offering_name ?? 'Gym offering'}
                                        value={requestStatus(request) + ' · ' + pesos(request.total_cents)}
                                    />
                                    {request.status === 'pending_payment' && request.latest_payment_status !== 'pending' && (
                                        <Link
                                            href={{ pathname: '/payments/submit/[purchaseId]', params: { purchaseId: String(request.id) } }}
                                            asChild
                                        >
                                            <Pressable className="min-h-12 justify-center">
                                                <Text className="text-orange font-semibold">Submit or resubmit payment</Text>
                                            </Pressable>
                                        </Link>
                                    )}
                                </View>
                            ))}
                            {!data.items.length && (
                                <Text className="text-muted">
                                    No requests on this page.
                                </Text>
                            )}
                            <Pager
                                page={requestsPage}
                                lastPage={data.last_page}
                                setPage={setRequestsPage}
                            />
                        </>
                    )}
                </QueryBody>
            </Section>

            <Section title="Membership and pass history">
                <QueryBody query={history}>
                    {(data) => (
                        <>
                            {data.items.map((term) => (
                                <View
                                    key={term.id}
                                    className="border-line gap-1 border-b pb-3"
                                >
                                    <Text className="text-ink font-semibold">
                                        {term.name}
                                    </Text>
                                    <Text className="text-muted">
                                        {dateLabel(term.starts_at)} –{' '}
                                        {dateLabel(term.expires_at)}
                                    </Text>
                                    <Text className="text-muted">
                                        {statusLabel[term.status]}
                                    </Text>
                                </View>
                            ))}
                            {!data.items.length && (
                                <Text className="text-muted">
                                    No confirmed memberships or passes on this
                                    page.
                                </Text>
                            )}
                            <Pager
                                page={historyPage}
                                lastPage={data.last_page}
                                setPage={setHistoryPage}
                            />
                        </>
                    )}
                </QueryBody>
            </Section>

            <Section title="Official gym rates">
                <QueryBody query={rates}>
                    {(data) => (
                        <>
                            {data.advertised_rates.map((rate) => (
                                <Detail
                                    key={rate.name}
                                    label={rate.name}
                                    value={pesos(rate.amount_cents)}
                                />
                            ))}
                            <Text className="text-sm text-muted">
                                Ask the front desk about eligibility and the
                                non-member rate. Purchase prices are shown on
                                each offering.
                            </Text>
                            <Text
                                accessibilityRole="header"
                                className="text-ink mt-3 text-base font-bold"
                            >
                                Discount eligibility
                            </Text>
                            {data.categories.map((category) => (
                                <View
                                    key={category.id}
                                    className="border-line gap-1 border-b pb-2"
                                >
                                    <Detail
                                        label={category.name}
                                        value={
                                            category.approved
                                                ? 'Approved'
                                                : 'Approval required'
                                        }
                                    />
                                    {category.description && (
                                        <Text className="text-sm text-muted">
                                            {category.description}
                                        </Text>
                                    )}
                                    {category.requires_identification && (
                                        <Text className="text-sm text-muted">
                                            Identification required.
                                        </Text>
                                    )}
                                </View>
                            ))}
                            {!data.categories.length && (
                                <Text className="text-muted">
                                    No discount categories are available.
                                </Text>
                            )}
                        </>
                    )}
                </QueryBody>
            </Section>
        </MemberScreen>
    );
}
