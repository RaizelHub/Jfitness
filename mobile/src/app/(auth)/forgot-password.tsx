import { AuthScreen } from '@/components/auth-screen';
import { FormField } from '@/components/form-field';

export default function ForgotPasswordScreen() {
    return (
        <AuthScreen
            title="RECOVER ACCESS"
            description="Use the email address on your JFitness account."
            action="Request reset link"
            backTo="/login"
        >
            <FormField
                label="Email address"
                placeholder="Email address"
                keyboardType="email-address"
                autoComplete="email"
                autoCapitalize="none"
            />
        </AuthScreen>
    );
}
