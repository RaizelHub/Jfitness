import type { Auth } from '@/types/auth';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            brandMark: string;
            auth: Auth | { user: null };
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
