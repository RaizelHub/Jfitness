import { AuthScreen } from '@/components/auth-screen';
import { FormField } from '@/components/form-field';

export default function VerifyEmailScreen() {
    return (
        <AuthScreen
            title="VERIFY EMAIL"
            description="Enter your six-digit email verification code."
            action="Verify email"
            backTo="/register"
        >
            <FormField
                label="Verification code"
                placeholder="6-digit code"
                keyboardType="number-pad"
                textContentType="oneTimeCode"
                autoComplete="one-time-code"
                maxLength={6}
            />
        </AuthScreen>
    );
}
