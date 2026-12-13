import { create } from 'zustand';
import { ApiError, api, type MemberProfile } from '@/lib/api';
import { queryClient } from '@/lib/query-client';
import {
    secureTokens,
    type StoredToken,
    type TokenScope,
} from '@/lib/secure-tokens';

type Session =
    | { status: 'restoring' | 'unavailable' }
    | { status: 'guest'; signIn?: boolean; notice?: string }
    | { status: 'verification'; expiresAt: string; resendAt: number }
    | { status: 'member'; profile: MemberProfile; expiresAt: string };

type Login = {
    email: string;
    password: string;
    two_factor_code?: string;
    recovery_code?: string;
};
type Grant = {
    token: string;
    token_type: string;
    expires_at: string;
    verification_required: boolean;
};
type Registration = {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
};
type SessionState = {
    session: Session;
    restore: () => Promise<void>;
    login: (input: Login) => Promise<void>;
    verify: (code: string) => Promise<void>;
    resend: () => Promise<void>;
    signOut: (notice?: string) => Promise<void>;
};

async function clearPrivateData() {
    await queryClient.cancelQueries();
    queryClient.clear();
    await Promise.all([
        secureTokens.remove('verification'),
        secureTokens.remove('member'),
    ]);
}

export const useSession = create<SessionState>((set, get) => {
    let revision = 0;
    let restored: Promise<void> | undefined;

    async function loadMember(token: StoredToken): Promise<Session> {
        const profile = await queryClient.fetchQuery({
            queryKey: ['auth', 'me'],
            queryFn: () => api.currentMember(token.bearer),
            staleTime: 0,
            gcTime: 0,
            retry: false,
            networkMode: 'always',
        });
        return { status: 'member', profile, expiresAt: token.expiresAt };
    }

    async function verificationToken() {
        const token = await secureTokens.read('verification');
        if (!token) {
            await clearPrivateData();
            set({
                session: {
                    status: 'guest',
                    signIn: true,
                    notice: 'Verification expired. Sign in again.',
                },
            });
            throw new ApiError(
                401,
                'verification_expired',
                'Verification expired. Sign in again.',
            );
        }
        return token;
    }

    async function verificationRequest(
        path: '/auth/verify-email' | '/auth/resend-otp',
        body: object,
    ) {
        const token = await verificationToken();
        try {
            await api.requestJson(path, {
                method: 'POST',
                bearer: token.bearer,
                body,
            });
        } catch (error) {
            if (
                error instanceof ApiError &&
                [401, 403].includes(error.status)
            ) {
                ++revision;
                await clearPrivateData();
                set({
                    session: {
                        status: 'guest',
                        signIn: true,
                        notice: 'Sign in again to continue.',
                    },
                });
            }
            throw error;
        }
    }

    return {
        session: { status: 'restoring' },
        restore() {
            if (restored) return restored;
            const attempt = ++revision;
            const previous = get().session;
            const apply = (session: Session) => {
                if (attempt === revision) set({ session });
            };
            if (previous.status === 'unavailable')
                apply({ status: 'restoring' });
            restored = (async () => {
                try {
                    const member = await secureTokens.read('member');
                    if (attempt !== revision) return;
                    if (member) {
                        apply(await loadMember(member));
                        return;
                    }
                    const pending = await secureTokens.read('verification');
                    if (attempt !== revision) return;
                    if (!pending) queryClient.clear();
                    apply(
                        pending
                            ? {
                                  status: 'verification',
                                  expiresAt: pending.expiresAt,
                                  resendAt:
                                      previous.status === 'verification'
                                          ? previous.resendAt
                                          : 0,
                              }
                            : previous.status === 'member' ||
                                previous.status === 'verification'
                              ? {
                                    status: 'guest',
                                    signIn: true,
                                    notice: 'Your session ended. Sign in again.',
                                }
                              : { status: 'guest' },
                    );
                } catch (error) {
                    if (attempt !== revision) return;
                    if (
                        error instanceof ApiError &&
                        [401, 403].includes(error.status)
                    ) {
                        try {
                            await clearPrivateData();
                            apply({
                                status: 'guest',
                                signIn: true,
                                notice: 'Your session ended. Sign in again.',
                            });
                        } catch {
                            apply({ status: 'unavailable' });
                        }
                    } else if (
                        previous.status !== 'member' ||
                        Date.parse(previous.expiresAt) <= Date.now()
                    ) {
                        apply({ status: 'unavailable' });
                    }
                }
            })().finally(() => {
                restored = undefined;
            });
            return restored;
        },
        async login(input) {
            ++revision;
            if (!(await secureTokens.available())) {
                throw new ApiError(
                    0,
                    'secure_storage_unavailable',
                    'Sign in through the JFitness Android app.',
                );
            }
            const grant = await api.requestJson<Grant>('/auth/login', {
                method: 'POST',
                body: { ...input, device_name: 'JFitness Android' },
            });
            if (
                !grant ||
                grant.token_type !== 'Bearer' ||
                typeof grant.token !== 'string' ||
                !grant.token ||
                typeof grant.verification_required !== 'boolean' ||
                !(Date.parse(grant.expires_at) > Date.now())
            ) {
                throw new ApiError(
                    0,
                    'invalid_response',
                    'JFitness could not establish a session.',
                );
            }
            const token = { bearer: grant.token, expiresAt: grant.expires_at };
            const scope: TokenScope = grant.verification_required
                ? 'verification'
                : 'member';
            try {
                await clearPrivateData();
                if (scope === 'verification') {
                    await secureTokens.write(scope, token);
                    set({
                        session: {
                            status: 'verification',
                            expiresAt: token.expiresAt,
                            resendAt: 0,
                        },
                    });
                } else {
                    const session = await loadMember(token);
                    await secureTokens.write(scope, token);
                    set({ session });
                }
            } catch (error) {
                await api
                    .requestJson('/auth/logout', {
                        method: 'POST',
                        bearer: token.bearer,
                    })
                    .catch(() => {});
                throw error;
            }
        },
        async verify(code) {
            await verificationRequest('/auth/verify-email', { code });
            ++revision;
            await clearPrivateData();
            set({
                session: {
                    status: 'guest',
                    signIn: true,
                    notice: 'Email verified. Sign in to continue.',
                },
            });
        },
        async resend() {
            const previous = get().session;
            if (
                previous.status !== 'verification' ||
                previous.resendAt > Date.now()
            )
                return;
            try {
                await verificationRequest('/auth/resend-otp', {});
                if (get().session.status === 'verification')
                    set({
                        session: { ...previous, resendAt: Date.now() + 60_000 },
                    });
            } catch (error) {
                if (
                    error instanceof ApiError &&
                    error.status === 429 &&
                    get().session.status === 'verification'
                ) {
                    set({
                        session: {
                            ...previous,
                            resendAt:
                                Date.now() + (error.retryAfter ?? 60) * 1000,
                        },
                    });
                }
                throw error;
            }
        },
        async signOut(successNotice) {
            ++revision;
            set({ session: { status: 'restoring' } });
            try {
                const token =
                    (await secureTokens.read('member').catch(() => null)) ??
                    (await secureTokens.read('verification').catch(() => null));
                await clearPrivateData();
                let notice = successNotice;
                if (token) {
                    try {
                        await api.requestJson('/auth/logout', {
                            method: 'POST',
                            bearer: token.bearer,
                        });
                    } catch (error) {
                        if (
                            !(error instanceof ApiError && error.status === 401)
                        ) {
                            notice =
                                'Signed out on this device. The server could not confirm revocation.';
                        }
                    }
                }
                set({ session: { status: 'guest', signIn: true, notice } });
            } catch {
                set({ session: { status: 'unavailable' } });
            }
        },
    };
});

export async function registerMember(input: Registration) {
    if (!(await secureTokens.available())) {
        throw new ApiError(
            0,
            'secure_storage_unavailable',
            'Register through the JFitness Android app.',
        );
    }
    await api.requestJson('/auth/register', { method: 'POST', body: input });
}
