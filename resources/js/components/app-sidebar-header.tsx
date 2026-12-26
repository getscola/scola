import { Breadcrumbs } from '@/components/breadcrumbs';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { type BreadcrumbItem as BreadcrumbItemType } from '@/types';
import { Link } from '@inertiajs/react';
import { ArrowLeft, Bell, Home } from 'lucide-react';

interface AppSidebarHeaderProps {
    breadcrumbs?: BreadcrumbItemType[];
    backHref?: string;
    unreadCount?: number;
}

export function AppSidebarHeader({ breadcrumbs = [], backHref, unreadCount = 3 }: AppSidebarHeaderProps) {
    const mobileTitle = breadcrumbs.length > 0 ? breadcrumbs[breadcrumbs.length - 1].title : 'Scola';

    return (
        <header className="sticky top-0 z-30 flex h-14 shrink-0 items-center justify-between gap-3 border-b border-[#BCCCDC] bg-white px-3 sm:px-4 md:h-15 md:px-6 lg:px-8">
            <div className="flex min-w-0 items-center gap-2">
                {backHref ? (
                    <Link
                        href={backHref}
                        aria-label="Go back"
                        className="inline-flex size-11 items-center justify-center rounded-lg text-[#102A43] hover:bg-[#E3ECF6] md:hidden"
                    >
                        <ArrowLeft className="size-5" />
                    </Link>
                ) : (
                    <SidebarTrigger className="inline-flex size-11 items-center justify-center rounded-lg text-[#102A43] hover:bg-[#E3ECF6] md:size-9" />
                )}

                {backHref && (
                    <SidebarTrigger className="hidden size-9 items-center justify-center rounded-lg text-[#102A43] hover:bg-[#E3ECF6] md:inline-flex" />
                )}

                <span className="truncate text-[15px] font-semibold tracking-tight text-[#102A43] md:hidden">
                    {mobileTitle}
                </span>

                <div className="hidden min-w-0 md:block">
                    <Breadcrumbs breadcrumbs={breadcrumbs} />
                </div>
            </div>

            <div className="flex items-center gap-2">
                <Link
                    href="/"
                    title="Go to Homepage"
                    aria-label="Go to Homepage"
                    className="inline-flex min-h-[44px] min-w-[44px] items-center justify-center gap-1.5 rounded-lg border border-[#BCCCDC] bg-white px-3 text-[12px] font-medium text-[#102A43] transition-colors hover:bg-[#E3ECF6]/60 md:min-h-[36px] md:min-w-0"
                >
                    <Home className="size-4 text-[#7899B5]" />
                    <span className="hidden sm:inline">Home</span>
                </Link>

                <Link
                    href="/notifications"
                    aria-label={`Notifications (${unreadCount} unread)`}
                    className="inline-flex min-h-[44px] min-w-[44px] items-center justify-center gap-1.5 rounded-lg border border-[#BCCCDC] bg-[#E3ECF6]/60 px-3 text-[12px] font-semibold text-[#102A43] transition-colors hover:bg-[#E3ECF6] md:min-h-[36px] md:min-w-0"
                >
                    <Bell className="size-4 text-[#102A43]" />
                    <span>{unreadCount}</span>
                </Link>
            </div>
        </header>
    );
}
