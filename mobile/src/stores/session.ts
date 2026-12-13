import { create } from 'zustand';
import { ApiError, api, type MemberProfile } from '@/lib/api';
import { queryClient } from '@/lib/query-client';
import { secureTokens } from '@/lib/secure-tokens';

type Session =
    | { status: 'restoring' | 'guest' | 'unavailable' }
    | { status: 'member'; profile: MemberProfile };

type SessionState = {
    session: Session;
    restore: () => Promise<void>;
};

let restoring: Promise<void> | undefined;

export const useSession = create<SessionState>((set) => ({
    session: { status: 'restoring' },
    restore() {
        if (restoring) {
            return restoring;
        }

        set({ session: { status: 'restoring' } });
        restoring = (async () => {
            try {
                const token = await secureTokens.read('member');
                if (!token) {
                    set({ session: { status: 'guest' } });
                    return;
                }

                const profile = await queryClient.fetchQuery({
                    queryKey: ['auth', 'me'],
                    queryFn: () => api.currentMember(token.bearer),
                    gcTime: 0,
                    staleTime: 0,
                    retry: false,
                    networkMode: 'always',
                });
                set({ session: { status: 'member', profile } });
            } catch (error) {
                if (
                    error instanceof ApiError &&
                    [401, 403].includes(error.status)
                ) {
                    try {
                        await secureTokens.remove('member');
                        set({ session: { status: 'guest' } });
                    } catch {
                        set({ session: { status: 'unavailable' } });
                    }
                } else {
                    set({ session: { status: 'unavailable' } });
                }
            }
        })().finally(() => {
            restoring = undefined;
        });

        return restoring;
    },
}));
