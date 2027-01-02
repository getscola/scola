import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { Link, usePage } from '@inertiajs/react';
import { Bell, FolderKanban, LayoutGrid, Settings } from 'lucide-react';
import AppLogo from './app-logo';

const primaryNavItems = [
    {
        title: 'Dashboard',
        href: '/dashboard',
        icon: LayoutGrid,
        match: (url: string) => url === '/dashboard' || url.startsWith('/dashboard?'),
    },
    {
        title: 'My Groups',
        href: '/groups',
        icon: FolderKanban,
        match: (url: string) => url === '/groups' || url.startsWith('/groups/'),
    },
    {
        title: 'Notifications',
        href: '/notifications',
        icon: Bell,
        badge: 3,
        match: (url: string) => url.startsWith('/notifications'),
    },
    {
        title: 'Settings',
        href: '/settings/profile',
        icon: Settings,
        match: (url: string) => url.startsWith('/settings'),
    },
];

export function AppSidebar() {
    const page = usePage();
    const currentUrl = page.url;

    return (
        <Sidebar collapsible="icon" variant="sidebar" className="border-r border-[#BCCCDC] bg-white">
            <SidebarHeader className="border-b border-[#E3ECF6] px-3 py-3.5">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild className="hover:bg-[#E3ECF6]/60">
                            <Link href="/" prefetch title="Go to Scola Homepage">
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent className="bg-white px-2 py-3">
                <SidebarGroup className="p-0">
                    <SidebarMenu className="gap-1">
                        {primaryNavItems.map((item) => {
                            const active = item.match(currentUrl);
                            return (
                                <SidebarMenuItem key={item.title}>
                                    <SidebarMenuButton
                                        asChild
                                        isActive={active}
                                        tooltip={{ children: item.title }}
                                        className={`h-10 rounded-lg px-3 text-[13px] transition-colors ${
                                            active
                                                ? 'bg-[#102A43] font-semibold text-white hover:bg-[#102A43] hover:text-white'
                                                : 'font-medium text-[#102A43] hover:bg-[#E3ECF6] hover:text-[#102A43]'
                                        }`}
                                    >
                                        <Link href={item.href} prefetch className="flex w-full items-center justify-between">
                                            <span className="flex items-center gap-2.5 truncate">
                                                <item.icon className="size-4 shrink-0" />
                                                <span className="truncate">{item.title}</span>
                                            </span>
                                            {item.badge && (
                                                <span
                                                    className={`ml-auto rounded-full px-1.5 py-0.5 text-[11px] leading-none font-semibold ${
                                                        active ? 'bg-white/20 text-white' : 'bg-[#E3ECF6] text-[#102A43]'
                                                    }`}
                                                >
                                                    {item.badge}
                                                </span>
                                            )}
                                        </Link>
                                    </SidebarMenuButton>
                                </SidebarMenuItem>
                            );
                        })}
                    </SidebarMenu>
                </SidebarGroup>
            </SidebarContent>

            <SidebarFooter className="border-t border-[#E3ECF6] bg-white p-2.5">
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
