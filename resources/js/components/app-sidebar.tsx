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
import { type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { Bell, FolderKanban, LayoutGrid } from 'lucide-react';
import AppLogo from './app-logo';

interface GroupSubNavItem {
    title: string;
    href: (groupId: string) => string;
    isActive: (url: string, groupId: string) => boolean;
}

const groupSubNavItems: GroupSubNavItem[] = [
    {
        title: 'Workspace',
        href: (id) => `/groups/${id}`,
        isActive: (url, id) => url === `/groups/${id}` || url.startsWith(`/groups/${id}?`),
    },
    {
        title: 'Projects',
        href: (id) => `/groups/${id}/projects`,
        isActive: (url, id) => url.startsWith(`/groups/${id}/projects`),
    },
    {
        title: 'My Tasks',
        href: (id) => `/groups/${id}/my-tasks`,
        isActive: (url, id) => url.startsWith(`/groups/${id}/my-tasks`),
    },
    {
        title: 'Board',
        href: (id) => `/groups/${id}/tasks`,
        isActive: (url, id) => url === `/groups/${id}/tasks` || url.startsWith(`/groups/${id}/tasks?`),
    },
    {
        title: 'Members & Roles',
        href: (id) => `/groups/${id}/settings`,
        isActive: (url, id) => url.startsWith(`/groups/${id}/settings`),
    },
    {
        title: 'Polls',
        href: (id) => `/groups/${id}/polls`,
        isActive: (url, id) => url.startsWith(`/groups/${id}/polls`),
    },
    {
        title: 'Settings',
        href: (id) => `/groups/${id}/settings`,
        isActive: (url, id) => url.startsWith(`/groups/${id}/settings`),
    },
];

export function AppSidebar() {
    const page = usePage<SharedData>();
    const currentUrl = page.url;

    const groupMatch = currentUrl.match(/^\/groups\/([^/?#]+)/);
    const activeGroupId = groupMatch ? groupMatch[1] : null;
    const sharedGroups = (page.props as { groups?: Array<{ public_id: string; name: string }> }).groups ?? [];
    const activeGroup = activeGroupId ? sharedGroups.find((g) => g.public_id === activeGroupId) : null;
    const activeGroupLabel = activeGroup?.name ?? activeGroupId ?? '';

    const isDashboard = currentUrl === '/dashboard' || currentUrl.startsWith('/dashboard?');
    const isGroups = currentUrl === '/groups' || currentUrl.startsWith('/groups/');
    const isNotifications = currentUrl.startsWith('/notifications');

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
                        {/* Dashboard */}
                        <SidebarMenuItem>
                            <SidebarMenuButton
                                asChild
                                isActive={isDashboard}
                                tooltip={{ children: 'Dashboard' }}
                                className={`h-10 rounded-lg px-3 text-[13px] transition-colors ${
                                    isDashboard
                                        ? 'bg-[#102A43] font-semibold text-white hover:bg-[#102A43] hover:text-white'
                                        : 'font-medium text-[#102A43] hover:bg-[#E3ECF6] hover:text-[#102A43]'
                                }`}
                            >
                                <Link href="/dashboard" prefetch className="flex w-full items-center gap-2.5 truncate">
                                    <LayoutGrid className="size-4 shrink-0" />
                                    <span className="truncate">Dashboard</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>

                        {/* My Groups + nested group sub-navigation directly underneath (matches wireframe) */}
                        <SidebarMenuItem>
                            <SidebarMenuButton
                                asChild
                                isActive={isGroups}
                                tooltip={{ children: 'My Groups' }}
                                className={`h-10 rounded-lg px-3 text-[13px] transition-colors ${
                                    isGroups
                                        ? 'bg-[#102A43] font-semibold text-white hover:bg-[#102A43] hover:text-white'
                                        : 'font-medium text-[#102A43] hover:bg-[#E3ECF6] hover:text-[#102A43]'
                                }`}
                            >
                                <Link href="/groups" prefetch className="flex w-full items-center gap-2.5 truncate">
                                    <FolderKanban className="size-4 shrink-0" />
                                    <span className="truncate">My Groups</span>
                                </Link>
                            </SidebarMenuButton>

                            {activeGroupId && (
                                <div className="mt-1.5 mb-1 ml-2.5 border-l border-[#D9E2EC] pl-2.5">
                                    <p className="truncate px-2 pb-1 text-[10px] font-semibold tracking-wider text-[#627D98] uppercase">
                                        GROUP: {activeGroupLabel}
                                    </p>
                                    <ul className="space-y-0.5">
                                        {groupSubNavItems.map((item) => {
                                            const active = item.isActive(currentUrl, activeGroupId);
                                            return (
                                                <li key={item.title}>
                                                    <Link
                                                        href={item.href(activeGroupId)}
                                                        prefetch
                                                        className={`block rounded-md px-2 py-1.5 text-[12px] transition-colors ${
                                                            active
                                                                ? 'bg-[#102A43] font-semibold text-white'
                                                                : 'font-medium text-[#334E68] hover:bg-[#E3ECF6] hover:text-[#102A43]'
                                                        }`}
                                                    >
                                                        {item.title}
                                                    </Link>
                                                </li>
                                            );
                                        })}
                                    </ul>
                                </div>
                            )}
                        </SidebarMenuItem>

                        {/* Notifications */}
                        <SidebarMenuItem>
                            <SidebarMenuButton
                                asChild
                                isActive={isNotifications}
                                tooltip={{ children: 'Notifications' }}
                                className={`h-10 rounded-lg px-3 text-[13px] transition-colors ${
                                    isNotifications
                                        ? 'bg-[#102A43] font-semibold text-white hover:bg-[#102A43] hover:text-white'
                                        : 'font-medium text-[#102A43] hover:bg-[#E3ECF6] hover:text-[#102A43]'
                                }`}
                            >
                                <Link href="/notifications" prefetch className="flex w-full items-center justify-between">
                                    <span className="flex items-center gap-2.5 truncate">
                                        <Bell className="size-4 shrink-0" />
                                        <span className="truncate">Notifications</span>
                                    </span>
                                    <span
                                        className={`ml-auto rounded-full px-1.5 py-0.5 text-[11px] leading-none font-semibold ${
                                            isNotifications ? 'bg-white/20 text-white' : 'bg-[#E3ECF6] text-[#102A43]'
                                        }`}
                                    >
                                        3
                                    </span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroup>
            </SidebarContent>

            <SidebarFooter className="border-t border-[#E3ECF6] bg-white p-2.5">
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
