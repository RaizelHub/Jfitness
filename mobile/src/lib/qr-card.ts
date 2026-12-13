import { useEffect, useState } from 'react';
import { useSession } from '@/stores/session';
import { ApiError, api } from '@/lib/api';
import { useMemberData, type Term } from '@/lib/membership-api';

const offlineWindow = 15 * 60 * 1000;

type Card = {
    profile: {
        name: string;
        number: string;
        email: string;
        email_verified: true;
    };
    membership: Term | null;
    image_path: string | null;
};

async function fetchCard(bearer: string) {
    const card = await api.requestJson<Card>('/qr-card', { bearer });
    if (
        !card ||
        typeof card.profile?.name !== 'string' ||
        !/^JF-[0-9]{8,20}$/.test(card.profile.number) ||
        card.profile.email_verified !== true ||
        (card.image_path !== null &&
            card.image_path !== '/api/v1/qr-card/image')
    ) {
        throw new ApiError(
            200,
            'invalid_response',
            'JFitness returned an invalid membership card.',
        );
    }

    // A revocation between the metadata and image requests must discard the old image.
    const image = card.image_path ? await api.membershipQrImage(bearer) : null;
    return { card, image, deadline: Date.now() + offlineWindow };
}

export function useQrCard() {
    const query = useMemberData('/qr-card', fetchCard, offlineWindow);
    const profile = useSession((state) =>
        state.session.status === 'member'
            ? state.session.profile.number
            : undefined,
    );
    const data =
        query.data?.card.profile.number === profile ? query.data : undefined;
    const deadline = query.data?.deadline;
    const [elapsedDeadline, setElapsedDeadline] = useState(0);

    useEffect(() => {
        if (!deadline) return;
        const expiry = setTimeout(
            () => setElapsedDeadline(deadline),
            Math.max(0, deadline - Date.now()),
        );
        return () => clearTimeout(expiry);
    }, [deadline]);

    const offline =
        query.error instanceof ApiError && query.error.code === 'network_error';
    const showCachedOffline =
        offline && deadline && deadline > elapsedDeadline;
    return {
        ...query,
        data,
        offline,
        image:
            data?.image && (!query.error || showCachedOffline)
                ? data.image
                : null,
    };
}
