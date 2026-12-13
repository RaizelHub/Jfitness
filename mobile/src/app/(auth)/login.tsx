import { View } from 'react-native';
import { AuthLink, AuthScreen } from '@/components/auth-screen';
import { FormField } from '@/components/form-field';

export default function LoginScreen() {
    return (
        <AuthScreen
            title="SIGN IN"
            description="Use your JFitness member account."
            action="Sign in"
            footer={<AuthLink href="/register">Create an account</AuthLink>}
        >
            <FormField
                label="Email address"
                placeholder="Email address"
                keyboardType="email-address"
                autoComplete="email"
                autoCapitalize="none"
            />
            <FormField
                label="Password"
                placeholder="Password"
                password
                autoComplete="current-password"
                autoCapitalize="none"
            />
            <View className="items-end">
                <AuthLink href="/forgot-password">Forgot password?</AuthLink>
            </View>
        </AuthScreen>
    );
}
