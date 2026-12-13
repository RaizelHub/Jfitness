import { useRef, useState } from 'react';
import { Keyboard } from 'react-native';
import { ApiError } from '@/lib/api';

export function useAuthForm() {
    const lock = useRef(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    async function run(
        task: () => Promise<void>,
        onError?: (error: unknown) => void,
    ) {
        if (lock.current) return;
        lock.current = true;
        setBusy(true);
        setError('');
        Keyboard.dismiss();
        try {
            await task();
        } catch (failure) {
            const field =
                failure instanceof ApiError
                    ? Object.values(failure.fields ?? {}).flat()[0]
                    : undefined;
            setError(
                failure instanceof ApiError
                    ? field || failure.message
                    : 'JFitness could not complete this request. Try again.',
            );
            onError?.(failure);
        } finally {
            lock.current = false;
            setBusy(false);
        }
    }
    return { busy, error, run };
}
