import { useRouter } from 'expo-router';
import { useState } from 'react';
import { AuthScreen } from '@/components/auth-screen';
import { FormField } from '@/components/form-field';
import { api } from '@/lib/api';
import { useResetLink } from '@/lib/reset-link';
import { useAuthForm } from '@/lib/use-auth-form';
import { useSession } from '@/stores/session';

export default function ResetPasswordScreen() {
    const router = useRouter();
    const link = useResetLink((state) => state.link);
    const signOut = useSession((state) => state.signOut);
    const [password, setPassword] = useState('');
    const [confirmation, setConfirmation] = useState('');
    const form = useAuthForm();

    function leave() {
        useResetLink.setState({ link: null });
        router.replace('/');
    }

    return (
        <AuthScreen
            title="RESET PASSWORD"
            description={
                link
                    ? 'Choose a new password for your member account.'
                    : 'Open the HTTPS link from your recovery email, or request a new link from sign in.'
            }
            action="Reset password"
            busy={form.busy}
            disabled={!password || password !== confirmation}
            error={form.error}
            notice={
                confirmation && password !== confirmation
                    ? 'Passwords must match.'
                    : undefined
            }
            onBack={leave}
            onSubmit={
                link
                    ? () =>
                          void form.run(async () => {
                              await api.requestJson('/auth/reset-password', {
                                  method: 'POST',
                                  body: {
                                      ...link,
                                      password,
                                      password_confirmation: confirmation,
                                  },
                              });
                              useResetLink.setState({ link: null });
                              await signOut(
                                  'Password updated. Sign in with your new password.',
                              );
                              router.replace('/');
                          })
                    : undefined
            }
        >
            {link && (
                <>
                    <FormField
                        label="New password"
                        password
                        value={password}
                        onChangeText={setPassword}
                        autoComplete="new-password"
                    />
                    <FormField
                        label="Confirm new password"
                        password
                        value={confirmation}
                        onChangeText={setConfirmation}
                        autoComplete="new-password"
                    />
                </>
            )}
        </AuthScreen>
    );
}
