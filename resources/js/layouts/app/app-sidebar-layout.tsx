import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { MobileBottomNav } from '@/components/mobile-bottom-nav';
import { type BreadcrumbItem } from '@/types';
import { type ReactNode } from 'react';

interface AppSidebarLayoutProps {
    children: ReactNode;
    breadcrumbs?: BreadcrumbItem[];
    backHref?: string;
}

export default function AppSidebarLayout({ children, breadcrumbs = [], backHref }: AppSidebarLayoutProps) {
    return (
        <AppShell variant="sidebar">
            <AppSidebar />
            <AppContent variant="sidebar" className="min-h-svh bg-white pb-20 md:pb-0">
                <AppSidebarHeader breadcrumbs={breadcrumbs} backHref={backHref} />
                <div className="mx-auto w-full max-w-[1440px] flex-1">{children}</div>
                <MobileBottomNav />
            </AppContent>
        </AppShell>
    );
}
