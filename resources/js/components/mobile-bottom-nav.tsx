import { Link, usePage } from '@inertiajs/react';
import { Bell, FolderKanban, LayoutGrid, User } from 'lucide-react';

export function MobileBottomNav({ unreadCount = 3 }: { unreadCount?: number }) {
    const currentUrl = usePage().url;

    const tabs = [
        {
            label: 'Dashboard',
            href: '/dashboard',
            icon: LayoutGrid,
            active: currentUrl === '/dashboard' || currentUrl.startsWith('/dashboard?'),
        },
        {
            label: 'Groups',
            href: '/groups',
            icon: FolderKanban,
            active: currentUrl === '/groups' || currentUrl.startsWith('/groups/'),
        },
        {
            label: 'Alerts',
            href: '/notifications',
            icon: Bell,
            badge: unreadCount,
            active: currentUrl.startsWith('/notifications'),
        },
        {
            label: 'Profile',
            href: '/settings/profile',
            icon: User,
            active: currentUrl.startsWith('/settings'),
        },
    ];

    return (
        <nav
            aria-label="Mobile navigation"
            className="fixed inset-x-0 bottom-0 z-40 grid grid-cols-4 border-t border-[#BCCCDC] bg-white pb-[env(safe-area-inset-bottom)] md:hidden"
        >
            {tabs.map((tab) => (
                <Link
                    key={tab.label}
                    href={tab.href}
                    prefetch
                    className={`relative flex min-h-[56px] flex-col items-center justify-center gap-1 text-[11px] transition-colors ${
                        tab.active ? 'font-semibold text-[#102A43]' : 'font-medium text-[#7899B5] hover:text-[#102A43]'
                    }`}
                >
                    <span className="relative flex items-center justify-center">
                        <tab.icon className="size-5" />
                        {tab.badge ? (
                            <span className="absolute -right-2.5 -top-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-[#102A43] px-1 text-[10px] font-semibold text-white">
                                {tab.badge}
                            </span>
                        ) : null}
                    </span>
                    <span>{tab.label}</span>
                    {tab.active && <span className="absolute inset-x-4 top-0 h-0.5 rounded-full bg-[#102A43]" />}
                </Link>
            ))}
        </nav>
    );
}
