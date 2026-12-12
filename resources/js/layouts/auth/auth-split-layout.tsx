import { Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSplitLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div
            data-brand-theme=""
            className="auth-frame bg-background text-foreground"
        >
            <aside
                className="auth-photo"
                aria-label="Illustrative gym photography"
            >
                <picture>
                    <source
                        media="(min-width: 56rem)"
                        srcSet="/brand/photos/auth-900.webp"
                    />
                    <img
                        alt=""
                        fetchPriority="high"
                        width={900}
                        height={1350}
                        className="absolute inset-0 size-full object-cover"
                    />
                </picture>
                <p className="auth-caption">Illustrative gym imagery</p>
            </aside>
            <main className="auth-panel">
                <div className="mx-auto w-full max-w-sm">
                    <Link href={home()} className="site-text-link text-sm">
                        <ArrowLeft size={16} aria-hidden /> Back to JFitness Gym
                    </Link>
                    <AppLogo className="mt-7 h-18 sm:h-21" />
                    <div className="mt-5 mb-6">
                        <h1 className="site-title auth-title">{title}</h1>
                        {description && (
                            <p className="mt-2 text-sm leading-relaxed text-muted-foreground">
                                {description}
                            </p>
                        )}
                    </div>
                    {children}
                </div>
            </main>
        </div>
    );
}
