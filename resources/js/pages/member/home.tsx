import { Head, Link, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { edit } from '@/routes/profile';
import type { Auth } from '@/types';

export default function MemberHome() {
    const { auth } = usePage<{ auth: Auth }>().props;

    return (
        <>
            <Head title="Member portal" />
            <h1 className="text-3xl font-semibold tracking-tight">
                Member portal
            </h1>
            <section
                aria-labelledby="profile-heading"
                className="mt-8 rounded-lg border bg-card p-5"
            >
                <h2 id="profile-heading" className="font-medium">
                    Account
                </h2>
                <p className="mt-2 font-medium break-words">{auth.user.name}</p>
                <p className="text-sm break-all text-muted-foreground">
                    {auth.user.email}
                </p>
                <Button asChild variant="outline" className="mt-5 h-11">
                    <Link href={edit()}>Edit profile</Link>
                </Button>
            </section>
        </>
    );
}
