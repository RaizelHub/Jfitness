import { useState } from 'react';
import { View } from 'react-native';
import { AuthLink, AuthScreen } from '@/components/auth-screen';
import { FormField } from '@/components/form-field';
import { ActionButton } from '@/components/action-button';
import { ApiError } from '@/lib/api';
import { useAuthForm } from '@/lib/use-auth-form';
import { useSession } from '@/stores/session';

export default function LoginScreen() {
    const session = useSession((state) => state.session);
    const login = useSession((state) => state.login);
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [factor, setFactor] = useState('');
    const [challenge, setChallenge] = useState(false);
    const [recovery, setRecovery] = useState(false);
    const form = useAuthForm();

    return (
        <AuthScreen
            title="SIGN IN"
            description="Use your JFitness member account."
            action="Sign in"
            busy={form.busy}
            disabled={
                !email.trim() || !password || (challenge && !factor.trim())
            }
            error={form.error}
            notice={session.status === 'guest' ? session.notice : undefined}
            onSubmit={() =>
                void form.run(
                    () =>
                        login({
                            email: email.trim(),
                            password,
                            ...(challenge
                                ? recovery
                                    ? { recovery_code: factor.trim() }
                                    : { two_factor_code: factor.trim() }
                                : {}),
                        }),
                    (error) => {
                        if (
                            error instanceof ApiError &&
                            error.code === 'two_factor_required'
                        )
                            setChallenge(true);
                    },
                )
            }
            footer={<AuthLink href="/register">Create an account</AuthLink>}
        >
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
                autoComplete="current-password"
                autoCapitalize="none"
                value={password}
                onChangeText={setPassword}
            />
            {challenge && (
                <>
                    <FormField
                        label={
                            recovery ? 'Recovery code' : 'Authenticator code'
                        }
                        keyboardType={recovery ? 'default' : 'number-pad'}
                        autoCapitalize="none"
                        maxLength={recovery ? 100 : 6}
                        value={factor}
                        onChangeText={setFactor}
                    />
                    <ActionButton
                        variant="outline"
                        label={
                            recovery
                                ? 'Use an authenticator code'
                                : 'Use a recovery code'
                        }
                        onPress={() => {
                            setFactor('');
                            setRecovery(!recovery);
                        }}
                    />
                </>
            )}
            <View className="items-end">
                <AuthLink href="/forgot-password">Forgot password?</AuthLink>
            </View>
        </AuthScreen>
    );
}
