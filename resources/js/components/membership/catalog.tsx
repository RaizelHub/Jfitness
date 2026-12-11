import { Head, Link } from '@inertiajs/react';
import type { ComponentProps, PropsWithChildren, ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import type { PageResults } from '@/types/membership';

export function CatalogPage({
    title,
    description,
    action,
    children,
}: PropsWithChildren<{
    title: string;
    description?: string;
    action?: ReactNode;
}>) {
    return (
        <>
            <Head title={title} />
            <header className="mb-6 flex flex-wrap items-end justify-between gap-4 border-b pb-5">
                <div className="min-w-0">
                    <h1 className="text-3xl font-semibold tracking-tight break-words sm:text-4xl">
                        {title}
                    </h1>
                    {description && (
                        <p className="mt-2 max-w-2xl text-sm leading-relaxed text-muted-foreground">
                            {description}
                        </p>
                    )}
                </div>
                {action}
            </header>
            <div className="min-w-0 space-y-6">{children}</div>
        </>
    );
}

export function CatalogPanel({
    title,
    children,
    className,
}: PropsWithChildren<{ title?: string; className?: string }>) {
    return (
        <section
            className={cn(
                'min-w-0 rounded-lg border bg-card p-4 sm:p-6',
                className,
            )}
        >
            {title && (
                <h2 className="mb-4 text-lg font-semibold tracking-tight">
                    {title}
                </h2>
            )}
            {children}
        </section>
    );
}

export function EmptyCatalog({ children }: PropsWithChildren) {
    return (
        <p className="rounded-lg border border-dashed px-4 py-7 text-sm text-muted-foreground">
            {children}
        </p>
    );
}

export function CatalogBadge({
    children,
    positive = false,
}: PropsWithChildren<{ positive?: boolean }>) {
    return (
        <Badge
            variant={positive ? 'secondary' : 'outline'}
            className="font-medium"
        >
            {children}
        </Badge>
    );
}

export function Field({
    id,
    label,
    error,
    children,
}: PropsWithChildren<{ id: string; label: string; error?: string }>) {
    return (
        <div className="grid min-w-0 gap-2">
            <Label htmlFor={id}>{label}</Label>
            {children}
            <InputError id={id + '-error'} message={error} />
        </div>
    );
}

export function FieldInput({
    id,
    label,
    error,
    ...props
}: ComponentProps<typeof Input> & {
    id: string;
    label: string;
    error?: string;
}) {
    return (
        <Field id={id} label={label} error={error}>
            <Input
                {...props}
                id={id}
                className={cn('h-11', props.className)}
                aria-invalid={Boolean(error)}
                aria-describedby={error ? id + '-error' : undefined}
            />
        </Field>
    );
}

const control =
    'min-h-11 w-full min-w-0 rounded-md border border-input bg-card px-3 py-2 text-base text-foreground focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ring aria-invalid:border-destructive md:text-sm';

export function FieldSelect({
    id,
    label,
    error,
    children,
    ...props
}: ComponentProps<'select'> & { id: string; label: string; error?: string }) {
    return (
        <Field id={id} label={label} error={error}>
            <select
                {...props}
                id={id}
                className={cn(control, props.className)}
                aria-invalid={Boolean(error)}
                aria-describedby={error ? id + '-error' : undefined}
            >
                {children}
            </select>
        </Field>
    );
}

export function FieldText({
    id,
    label,
    error,
    ...props
}: ComponentProps<'textarea'> & { id: string; label: string; error?: string }) {
    return (
        <Field id={id} label={label} error={error}>
            <textarea
                rows={3}
                {...props}
                id={id}
                className={cn(control, props.className)}
                aria-invalid={Boolean(error)}
                aria-describedby={error ? id + '-error' : undefined}
            />
        </Field>
    );
}

export function Pager({ page }: { page: PageResults<unknown> }) {
    if (page.last_page < 2) return null;

    return (
        <nav
            aria-label="Pagination"
            className="mt-4 flex flex-wrap items-center justify-between gap-2"
        >
            <p className="text-sm text-muted-foreground">
                Page {page.current_page} of {page.last_page}
            </p>
            <div className="flex gap-2">
                {page.prev_page_url && (
                    <Button variant="outline" asChild>
                        <Link preserveScroll href={page.prev_page_url}>
                            Previous
                        </Link>
                    </Button>
                )}
                {page.next_page_url && (
                    <Button variant="outline" asChild>
                        <Link preserveScroll href={page.next_page_url}>
                            Next
                        </Link>
                    </Button>
                )}
            </div>
        </nav>
    );
}
