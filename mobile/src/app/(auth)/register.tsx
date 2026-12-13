import { useState } from 'react';
import { useRouter } from 'expo-router';
import { AuthLink, AuthScreen } from '@/components/auth-screen';
import { FormField } from '@/components/form-field';
import { useAuthForm } from '@/lib/use-auth-form';
import { registerMember, useSession } from '@/stores/session';

export default function RegisterScreen() {
    const router = useRouter();
    const [name, setName] = useState('');
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [confirmation, setConfirmation] = useState('');
    const form = useAuthForm();

    return (
        <AuthScreen
            title="JOIN JFITNESS"
            description="Create your member account."
            action="Create account"
            busy={form.busy}
            disabled={
                !name.trim() ||
                !email.trim() ||
                !password ||
                password !== confirmation
            }
            error={form.error}
            notice={
                confirmation && password !== confirmation
                    ? 'Passwords must match.'
                    : undefined
            }
            onSubmit={() =>
                void form.run(async () => {
                    await registerMember({
                        name: name.trim(),
                        email: email.trim(),
                        password,
                        password_confirmation: confirmation,
                    });
                    setPassword('');
                    setConfirmation('');
                    useSession.setState({
                        session: {
                            status: 'guest',
                            signIn: true,
                            notice: 'Sign in to continue. If verification is needed, check your email.',
                        },
                    });
                    router.replace('/login');
                })
            }
            footer={
                <AuthLink href="/login">Already a member? Sign in</AuthLink>
            }
        >
            <FormField
                label="Full name"
                autoComplete="name"
                autoCapitalize="words"
                value={name}
                onChangeText={setName}
            />
            <FormField
                label="Email address"
                keyboardType="email-address"
                autoComplete="email"
                autoCapitalize="none"
                value={email}
                onChangeText={setEmail}
            />
            <FormField
                label="Password"
                password
                autoComplete="new-password"
                value={password}
                onChangeText={setPassword}
            />
            <FormField
                label="Confirm password"
                password
                autoComplete="new-password"
                value={confirmation}
                onChangeText={setConfirmation}
            />
        </AuthScreen>
    );
}
