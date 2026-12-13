import { useEffect, useState } from 'react';
import { ActionButton } from '@/components/action-button';
import { AuthScreen } from '@/components/auth-screen';
import { FormField } from '@/components/form-field';
import { useAuthForm } from '@/lib/use-auth-form';
import { useSession } from '@/stores/session';

export default function VerifyEmailScreen() {
    const { session, verify, resend, signOut } = useSession();
    const [code, setCode] = useState('');
    const [notice, setNotice] = useState('');
    const [now, setNow] = useState(Date.now);
    const form = useAuthForm();

    useEffect(() => {
        const interval = setInterval(() => setNow(Date.now()), 1000);
        return () => clearInterval(interval);
    }, []);

    if (session.status !== 'verification') return null;
    const remaining = Math.max(0, Math.ceil((session.resendAt - now) / 1000));
    const expired = Date.parse(session.expiresAt) <= now;

    return (
        <AuthScreen
            title="VERIFY EMAIL"
            description="Enter the six-digit code from your email."
            action="Verify email"
            busy={form.busy}
            disabled={code.length !== 6 || expired}
            error={form.error}
            notice={
                expired
                    ? 'Your verification session expired. Sign in again.'
                    : notice
            }
            onBack={() => void form.run(signOut)}
            onSubmit={() => void form.run(() => verify(code))}
            footer={
                <ActionButton
                    variant="outline"
                    label="Return to sign in"
                    disabled={form.busy}
                    onPress={() => void form.run(signOut)}
                />
            }
        >
            <FormField
                label="Verification code"
                inputMode="numeric"
                autoComplete="one-time-code"
                textContentType="oneTimeCode"
                value={code}
                onChangeText={(text) =>
                    setCode(text.replace(/\D/g, '').slice(0, 6))
                }
            />
            <ActionButton
                variant="outline"
                disabled={form.busy || remaining > 0 || expired}
                label={
                    remaining > 0
                        ? 'Resend in ' + remaining + 's'
                        : 'Resend code'
                }
                onPress={() =>
                    void form.run(async () => {
                        await resend();
                        setCode('');
                        setNotice(
                            'A new code was requested. Check your email.',
                        );
                    })
                }
            />
        </AuthScreen>
    );
}
