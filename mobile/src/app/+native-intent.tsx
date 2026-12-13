import { readResetLink, useResetLink } from '@/lib/reset-link';

export function redirectSystemPath({ path }: { path: string }): string {
    if (!path.includes('reset-password')) return path;
    useResetLink.setState({ link: readResetLink(path) });
    return '/reset-password';
}
