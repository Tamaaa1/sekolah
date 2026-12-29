import { lazy, Suspense, type ComponentProps, type ReactNode } from 'react';
import { createInertiaApp } from '@inertiajs/react';
import { initializeTheme } from '@/hooks/use-appearance';
import type AppLayoutType from '@/layouts/app-layout';
import type AuthLayoutType from '@/layouts/auth-layout';

const LazyAppLayout = lazy(() => import('@/layouts/app-layout'));
const LazyAuthLayout = lazy(() => import('@/layouts/auth-layout'));
const LazySettingsLayout = lazy(() => import('@/layouts/settings/layout'));
const LazyToaster = lazy(() =>
    import('@/components/ui/sonner').then((module) => ({
        default: module.Toaster,
    })),
);

function DeferredAppLayout({
    children,
    ...props
}: ComponentProps<typeof AppLayoutType>) {
    return (
        <Suspense fallback={<div className="min-h-screen bg-canvas-admin" />}>
            <LazyAppLayout {...props}>{children}</LazyAppLayout>
        </Suspense>
    );
}

function DeferredAuthLayout({
    children,
    ...props
}: ComponentProps<typeof AuthLayoutType>) {
    return (
        <Suspense fallback={<div className="min-h-screen bg-canvas-paper" />}>
            <LazyAuthLayout {...props}>{children}</LazyAuthLayout>
        </Suspense>
    );
}

function DeferredSettingsLayout({ children }: { children: ReactNode }) {
    return (
        <Suspense fallback={<div className="min-h-[320px]" />}>
            <LazySettingsLayout>{children}</LazySettingsLayout>
        </Suspense>
    );
}

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => {
        if (!title) return appName;
        if (title.includes(appName) || title.includes('|')) return title;
        return `${title} - ${appName}`;
    },
    layout: (name) => {
        switch (true) {
            case name.startsWith('auth/'):
                return DeferredAuthLayout;
            case name.startsWith('settings/'):
                return [DeferredAppLayout, DeferredSettingsLayout];
            default:
                return null;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <>
                {app}
                <Suspense fallback={null}>
                    <LazyToaster />
                </Suspense>
            </>
        );
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on load...
initializeTheme();
