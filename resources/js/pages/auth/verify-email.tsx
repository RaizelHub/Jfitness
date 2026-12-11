import { Form, Head, Link, usePage } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { edit } from '@/routes/profile';
import { send, verify } from '@/routes/verification';
import type { Auth } from '@/types';

export default function VerifyEmail({ status }: { status?: string }) {
    const { auth } = usePage<{ auth: Auth }>().props;

    return (
        <>
            <Head title="Verify your email" />
            <p className="mb-5 text-sm text-muted-foreground">
                Enter the six-digit code for{' '}
                <strong className="break-all text-foreground">
                    {auth.user.email}
                </strong>
                .
            </p>
            {status && (
                <p
                    role="status"
                    className="mb-4 rounded-md bg-accent p-3 text-sm text-accent-foreground"
                >
                    {status}
                </p>
            )}

            <Form
                {...verify.form()}
                resetOnError={['code']}
                className="grid gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="verification-code">
                                Verification code
                            </Label>
                            <Input
                                id="verification-code"
                                name="code"
                                inputMode="numeric"
                                autoComplete="one-time-code"
                                pattern="[0-9]{6}"
                                maxLength={6}
                                required
                                className="h-11 font-mono tracking-[0.3em]"
                                aria-invalid={Boolean(errors.code)}
                                aria-describedby={
                                    errors.code
                                        ? 'verification-error'
                                        : undefined
                                }
                            />
                            <InputError
                                id="verification-error"
                                message={errors.code}
                            />
                        </div>
                        <Button
                            type="submit"
                            className="h-11"
                            disabled={processing}
                        >
                            {processing && <Spinner />} Verify email
                        </Button>
                    </>
                )}
            </Form>

            <div className="mt-5 border-t pt-4">
                <Form {...send.form()} className="grid gap-2">
                    {({ processing, errors }) => (
                        <>
                            <Button
                                type="submit"
                                variant="outline"
                                className="h-11"
                                disabled={processing}
                            >
                                {processing && <Spinner />} Send a new code
                            </Button>
                            <InputError message={errors.resend} />
                        </>
                    )}
                </Form>
                <div className="mt-2 flex flex-wrap items-center justify-between gap-2">
                    <Button variant="ghost" className="h-11" asChild>
                        <Link href={edit()}>Change email</Link>
                    </Button>
                    <Button variant="ghost" className="h-11" asChild>
                        <Link href={logout()} as="button">
                            Sign out
                        </Link>
                    </Button>
                </div>
            </div>
        </>
    );
}

VerifyEmail.layout = { title: 'Verify your email' };
