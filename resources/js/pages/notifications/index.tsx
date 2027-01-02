import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { Bell, CheckCheck } from 'lucide-react';
import { useMemo, useState } from 'react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Notifications', href: '/notifications' }];

export interface NotificationRecord {
    id: string;
    type: string;
    message: string;
    target_url: string;
    read_at: string | null;
    created_at: string | null;
}

export interface NotificationsIndexProps {
    notifications?: {
        data: NotificationRecord[];
    };
    filters?: {
        unread: boolean;
    };
}

function formatEventType(type: string): string {
    return type
        .replace(/^.*\\/, '')
        .replace(/[_-]+/g, ' ')
        .replace(/\b\w/g, (char) => char.toUpperCase());
}

function formatTimestamp(iso: string | null): string {
    if (!iso) return '';
    return iso.replace('T', ' ').slice(0, 16);
}

export default function NotificationsIndex({ notifications, filters }: NotificationsIndexProps) {
    const [filter, setFilter] = useState<'all' | 'unread'>(filters?.unread ? 'unread' : 'all');

    const items = useMemo(() => notifications?.data ?? [], [notifications]);
    const unreadCount = useMemo(() => items.filter((item) => item.read_at === null).length, [items]);
    const visibleItems = useMemo(() => (filter === 'unread' ? items.filter((item) => item.read_at === null) : items), [filter, items]);

    const handleMarkAllRead = () => {
        router.post('/notifications/read-all', {}, { preserveScroll: true });
    };

    const handleMarkRead = (id: string) => {
        router.post(`/notifications/${id}/read`, {}, { preserveScroll: true });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Notifications" />

            <div className="mx-auto flex w-full max-w-4xl flex-col gap-5 p-3 sm:p-4 md:p-6">
                <header className="flex flex-col gap-3 border-b border-[#E3ECF6] pb-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-[22px] font-semibold tracking-tight text-[#102A43]">Notifications</h1>
                        <p className="text-[13px] text-[#486581]">In-app alerts for your assigned tasks, reviews, and group updates.</p>
                    </div>
                    <button
                        type="button"
                        onClick={handleMarkAllRead}
                        disabled={unreadCount === 0}
                        className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-[#BCCCDC] bg-white px-4 text-[13px] font-medium text-[#102A43] transition-colors hover:bg-[#E3ECF6]/60 disabled:cursor-not-allowed disabled:opacity-50 sm:min-h-[38px] sm:w-auto"
                    >
                        <CheckCheck className="size-4" />
                        <span>Mark all as read</span>
                    </button>
                </header>

                <div className="flex items-center gap-2">
                    {(['all', 'unread'] as const).map((tab) => (
                        <button
                            key={tab}
                            type="button"
                            onClick={() => setFilter(tab)}
                            className={`min-h-[40px] cursor-pointer rounded-lg px-3.5 text-[13px] font-medium transition-colors ${
                                filter === tab
                                    ? 'bg-[#102A43] text-white'
                                    : 'border border-[#BCCCDC] bg-white text-[#486581] hover:bg-[#E3ECF6]/60 hover:text-[#102A43]'
                            }`}
                        >
                            {tab === 'all' ? `All (${items.length})` : `Unread (${unreadCount})`}
                        </button>
                    ))}
                </div>

                {visibleItems.length === 0 ? (
                    <div className="flex flex-col items-center justify-center rounded-xl border border-dashed border-[#BCCCDC] bg-[#F7FAFC] px-4 py-12 text-center">
                        <Bell className="size-6 text-[#7899B5]" />
                        <p className="mt-2 text-[14px] font-medium text-[#102A43]">
                            {filter === 'unread' ? 'No unread notifications' : 'No notifications yet'}
                        </p>
                        <p className="mt-1 text-[12px] text-[#486581]">You are all caught up.</p>
                    </div>
                ) : (
                    <ul className="flex flex-col gap-3">
                        {visibleItems.map((alert) => {
                            const isUnread = alert.read_at === null;
                            return (
                                <li
                                    key={alert.id}
                                    className={`flex flex-col gap-3 rounded-xl border p-4 sm:flex-row sm:items-center sm:justify-between ${
                                        isUnread ? 'border-[#BCCCDC] bg-[#E3ECF6]/40' : 'border-[#E3ECF6] bg-white'
                                    }`}
                                >
                                    <div className="min-w-0">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span
                                                className={`rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ${
                                                    isUnread
                                                        ? 'border-[#102A43] bg-[#102A43] text-white'
                                                        : 'border-[#D9E2EC] bg-[#F8FAFC] text-[#486581]'
                                                }`}
                                            >
                                                {formatEventType(alert.type)}
                                            </span>
                                            {isUnread && <span className="text-[11px] font-semibold text-[#102A43]">Unread</span>}
                                            {alert.created_at && (
                                                <span className="font-mono text-[11px] text-[#7899B5]">{formatTimestamp(alert.created_at)}</span>
                                            )}
                                        </div>
                                        <p className="mt-1.5 text-[13px] text-[#102A43]">{alert.message}</p>
                                    </div>
                                    <div className="flex shrink-0 items-center gap-2">
                                        {alert.target_url && (
                                            <Link
                                                href={alert.target_url}
                                                className="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-lg bg-[#102A43] px-3.5 text-[12px] font-medium text-white hover:bg-[#243B53] sm:min-h-[34px] sm:flex-none"
                                            >
                                                Open
                                            </Link>
                                        )}
                                        {isUnread && (
                                            <button
                                                type="button"
                                                onClick={() => handleMarkRead(alert.id)}
                                                className="inline-flex min-h-[44px] flex-1 cursor-pointer items-center justify-center rounded-lg border border-[#BCCCDC] bg-white px-3 text-[12px] font-medium text-[#102A43] hover:bg-[#E3ECF6]/60 sm:min-h-[34px] sm:flex-none"
                                            >
                                                Mark read
                                            </button>
                                        )}
                                    </div>
                                </li>
                            );
                        })}
                    </ul>
                )}
            </div>
        </AppLayout>
    );
}
