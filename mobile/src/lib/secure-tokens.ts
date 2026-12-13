import * as SecureStore from 'expo-secure-store';

export type TokenScope = 'member' | 'verification';

export type StoredToken = {
    bearer: string;
    expiresAt: string;
};

const keys: Record<TokenScope, string> = {
    member: 'jfitness.mobile.member',
    verification: 'jfitness.mobile.verification',
};

function readToken(value: string): StoredToken | null {
    try {
        const item: unknown = JSON.parse(value);
        if (
            item &&
            typeof item === 'object' &&
            'bearer' in item &&
            'expiresAt' in item &&
            typeof item.bearer === 'string' &&
            item.bearer.length > 0 &&
            typeof item.expiresAt === 'string' &&
            Date.parse(item.expiresAt) > Date.now()
        ) {
            return { bearer: item.bearer, expiresAt: item.expiresAt };
        }
    } catch {
        // A stale or unreadable entry is removed during hydration.
    }

    return null;
}

export const secureTokens = {
    available: SecureStore.isAvailableAsync,
    async read(scope: TokenScope): Promise<StoredToken | null> {
        if (!(await SecureStore.isAvailableAsync())) {
            return null;
        }

        const value = await SecureStore.getItemAsync(keys[scope]);
        if (value === null) {
            return null;
        }

        const token = readToken(value);
        if (token === null) {
            await SecureStore.deleteItemAsync(keys[scope]);
        }

        return token;
    },

    async write(scope: TokenScope, token: StoredToken): Promise<void> {
        if (!(await SecureStore.isAvailableAsync())) {
            throw new Error('Secure token storage is unavailable.');
        }

        await SecureStore.setItemAsync(keys[scope], JSON.stringify(token));
    },

    async remove(scope: TokenScope): Promise<void> {
        if (await SecureStore.isAvailableAsync()) {
            await SecureStore.deleteItemAsync(keys[scope]);
        }
    },
};
