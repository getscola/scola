import { LucideIcon } from 'lucide-react';

export interface Auth {
    user: User | null;
}

export interface SharedGroup {
    public_id: string;
    name: string;
    is_leader: boolean;
}

export interface FlashMessages {
    success: string | null;
    error: string | null;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavGroup {
    title: string;
    items: NavItem[];
}

export interface NavItem {
    title: string;
    url: string;
    icon?: LucideIcon | null;
    isActive?: boolean;
}

export interface SharedData {
    auth: Auth;
    unread_notifications_count: number;
    groups: SharedGroup[];
    flash: FlashMessages;
    errors?: Record<string, string>;
    [key: string]: unknown;
}

export interface User {
    id: number;
    name: string;
    email: string;
    email_verified_at: string | null;
    messenger_url: string | null;
    avatar?: string;
}
