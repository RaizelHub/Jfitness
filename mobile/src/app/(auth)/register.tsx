import { View } from 'react-native';
import { AuthLink, AuthScreen } from '@/components/auth-screen';
import { FormField } from '@/components/form-field';

export default function RegisterScreen() {
    return (
        <AuthScreen
            title="JOIN JFITNESS"
            description="Set up your member account."
            action="Create account"
            footer={
                <View className="w-full flex-row flex-wrap justify-between gap-3">
                    <AuthLink href="/login">Already a member?</AuthLink>
                    <AuthLink href="/verify-email">I have a code</AuthLink>
                </View>
            }
        >
            <FormField
                label="Full name"
                placeholder="Full name"
                autoComplete="name"
                autoCapitalize="words"
            />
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
                autoComplete="new-password"
                autoCapitalize="none"
                password
            />
            <FormField
                label="Confirm password"
                placeholder="Confirm password"
                autoComplete="new-password"
                autoCapitalize="none"
                password
            />
        </AuthScreen>
    );
}
