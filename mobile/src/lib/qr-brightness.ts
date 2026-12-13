import * as Brightness from 'expo-brightness';
import { useEffect } from 'react';
import { AppState, Platform } from 'react-native';

// Serialize activity overrides across modal and AppState transitions.
let pending = Promise.resolve();

export function useQrBrightness(active: boolean) {
    useEffect(() => {
        if (!active || Platform.OS !== 'android') return;
        let release: (() => Promise<void>) | undefined;

        const sync = (showing: boolean) => {
            pending = pending
                .then(async () => {
                    if (!showing) {
                        const restore = release;
                        release = undefined;
                        await restore?.();
                    } else if (
                        !release &&
                        (await Brightness.isAvailableAsync())
                    ) {
                        const usingSystem =
                            await Brightness.isUsingSystemBrightnessAsync();
                        const current = await Brightness.getBrightnessAsync();
                        release = usingSystem
                            ? Brightness.restoreSystemBrightnessAsync
                            : () => Brightness.setBrightnessAsync(current);
                        await Brightness.setBrightnessAsync(1);
                    }
                })
                .catch(() => {
                    // QR presentation remains usable without a brightness override.
                });
        };

        sync(AppState.currentState === 'active');
        const subscription = AppState.addEventListener('change', (state) =>
            sync(state === 'active'),
        );
        return () => {
            subscription.remove();
            sync(false);
        };
    }, [active]);
}
