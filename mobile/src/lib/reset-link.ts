import { create } from 'zustand';

type ResetLink = { email: string; token: string };

export const useResetLink = create<{ link: ResetLink | null }>(() => ({
    link: null,
}));

export function readResetLink(path: string): ResetLink | null {
    try {
        const origin = new URL(process.env.EXPO_PUBLIC_API_URL ?? '').origin;
        const url = new URL(path.trim());
        const token = /^\/reset-password\/([a-f0-9]{64})$/.exec(
            url.pathname,
        )?.[1];
        const addresses = url.searchParams.getAll('email');
        const [email] = addresses;
        if (
            url.protocol === 'https:' &&
            url.origin === origin &&
            !url.username &&
            !url.password &&
            !url.hash &&
            token &&
            email &&
            addresses.length === 1 &&
            email.length <= 254 &&
            /^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)
        ) {
            return { email, token };
        }
    } catch {
        // Invalid links fall back to the recovery entry screen.
    }
    return null;
}
