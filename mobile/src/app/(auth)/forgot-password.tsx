import { useState } from 'react';
import { AuthScreen } from '@/components/auth-screen';
import { FormField } from '@/components/form-field';
import { api } from '@/lib/api';
import { useAuthForm } from '@/lib/use-auth-form';

export default function ForgotPasswordScreen() {
    const [email, setEmail] = useState('');
    const [sent, setSent] = useState(false);
    const form = useAuthForm();
    return (
        <AuthScreen
            title="RECOVER ACCESS"
            description="Use the email address on your member account."
            action="Request reset link"
            backTo="/login"
            busy={form.busy}
            disabled={!email.trim() || sent}
            error={form.error}
            notice={
                sent
                    ? 'If an account matches that address, password reset instructions will be sent.'
                    : undefined
            }
            onSubmit={() =>
                void form.run(async () => {
                    await api.requestJson('/auth/forgot-password', {
                        method: 'POST',
                        body: { email: email.trim() },
                    });
                    setSent(true);
                })
            }
        >
            <FormField
                label="Email address"
                keyboardType="email-address"
                autoComplete="email"
                autoCapitalize="none"
                value={email}
                onChangeText={(value) => {
                    setEmail(value);
                    setSent(false);
                }}
            />
        </AuthScreen>
    );
}
