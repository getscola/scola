import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { Bell, CheckCheck } from 'lucide-react';
import { useState } from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Notifications', href: '/notifications' },
];

interface AlertItem {
    id: string;
    type: string;
    message: string;
    time: string;
    href: string;
    read: boolean;
}

const INITIAL_ALERTS: AlertItem[] = [
    {
        id: 'n-1',
        type: 'Task Assigned',
        message: 'You were assigned "Draft Chapter 2 Methodology" in Capstone Group 4B.',
        time: '2m ago',
        href: '/groups/capstone-4b',
        read: false,
    },
    {
        id: 'n-2',
        type: 'Review Submitted',
        message: 'J. Reyes uploaded batch v2 for "Database Schema v2 SQL".',
        time: '2h ago',
        href: '/groups/capstone-4b',
        read: false,
    },
    {
        id: 'n-3',
        type: 'Access Request',
        message: 'L. Tan requested read-only access to the Research role board.',
        time: '5h ago',
        href: '/groups/capstone-4b/settings',
        read: false,
    },
];

export default function NotificationsIndex() {
    const [alerts, setAlerts] = useState<AlertItem[]>(INITIAL_ALERTS);
    const [filter, setFilter] = useState<'all' | 'unread'>('all');

    const unreadCount = alerts.filter((a) => !a.read).length;
    const visibleAlerts = filter === 'unread' ? alerts.filter((a) => !a.read) : alerts;

    const markAllRead = () => setAlerts((prev) => prev.map((a) => ({ ...a, read: true })));
    const markOneRead = (id: string) => setAlerts((prev) => prev.map((a) => (a.id === id ? { ...a, read: true } : a)));

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Notifications" />

            <div className="flex flex-col gap-5 p-3 sm:p-4 md:p-5 lg:p-8">
                <header className="flex flex-col gap-3 border-b border-[#E3ECF6] pb-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-[22px] font-semibold tracking-tight text-[#102A43]">Notifications</h1>
                        <p className="text-[13px] text-[#486581]">In-app updates for your tasks, reviews, and group invites.</p>
                    </div>
                    <button
                        type="button"
                        onClick={markAllRead}
                        disabled={unreadCount === 0}
                        className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-[#BCCCDC] bg-white px-4 text-[13px] font-medium text-[#102A43] transition-colors hover:bg-[#E3ECF6]/60 disabled:opacity-50 sm:min-h-[38px] sm:w-auto"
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
                            {tab === 'all' ? `All (${alerts.length})` : `Unread (${unreadCount})`}
                        </button>
                    ))}
                </div>

                {visibleAlerts.length === 0 ? (
                    <div className="flex flex-col items-center justify-center rounded-xl border border-dashed border-[#BCCCDC] bg-[#F7FAFC] px-4 py-12 text-center">
                        <Bell className="size-6 text-[#7899B5]" />
                        <p className="mt-2 text-[14px] font-medium text-[#102A43]">No unread notifications</p>
                        <p className="mt-1 text-[12px] text-[#486581]">You are all caught up.</p>
                    </div>
                ) : (
                    <ul className="flex flex-col gap-3">
                        {visibleAlerts.map((alert) => (
                            <li
                                key={alert.id}
                                className={`flex flex-col gap-3 rounded-xl border p-4 sm:flex-row sm:items-center sm:justify-between ${
                                    alert.read ? 'border-[#E3ECF6] bg-white' : 'border-[#BCCCDC] bg-[#E3ECF6]/30'
                                }`}
                            >
                                <div className="min-w-0">
                                    <div className="flex items-center gap-2">
                                        <span className="rounded bg-[#E3ECF6] px-2 py-0.5 text-[11px] font-semibold text-[#102A43]">
                                            {alert.type}
                                        </span>
                                        <span className="text-[11px] text-[#7899B5]">{alert.time}</span>
                                    </div>
                                    <p className="mt-1.5 text-[13px] text-[#102A43]">{alert.message}</p>
                                </div>
                                <div className="flex shrink-0 items-center gap-2">
                                    <Link
                                        href={alert.href}
                                        className="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-lg bg-[#102A43] px-3.5 text-[12px] font-medium text-white hover:bg-[#0B1F33] sm:min-h-[34px] sm:flex-none"
                                    >
                                        Open
                                    </Link>
                                    {!alert.read && (
                                        <button
                                            type="button"
                                            onClick={() => markOneRead(alert.id)}
                                            className="inline-flex min-h-[44px] flex-1 cursor-pointer items-center justify-center rounded-lg border border-[#BCCCDC] bg-white px-3 text-[12px] font-medium text-[#102A43] hover:bg-[#E3ECF6]/60 sm:min-h-[34px] sm:flex-none"
                                        >
                                            Mark read
                                        </button>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </AppLayout>
    );
}
