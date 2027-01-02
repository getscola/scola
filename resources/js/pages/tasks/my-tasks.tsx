import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { Calendar, CheckCircle2, ClipboardList, KanbanSquare } from 'lucide-react';
import { useState } from 'react';

type BackendTaskStatus = 'todo' | 'in_progress' | 'for_review' | 'completed';
type BackendTaskPriority = 'low' | 'medium' | 'high' | 'urgent';

export interface MyTaskItem {
    public_id: string;
    title: string;
    description: string | null;
    priority: BackendTaskPriority;
    status: BackendTaskStatus;
    due_at: string | null;
    project: {
        public_id: string;
        title: string;
    };
    role: {
        id: number;
        name: string;
    } | null;
    reviewer: {
        id: number;
        name: string;
        email: string;
    } | null;
}

interface MyTasksProps {
    group?: {
        public_id: string;
        name: string;
        leader_user_id: number;
    };
    tasks?: MyTaskItem[];
}

const STATUS_LABELS: Record<BackendTaskStatus, string> = {
    todo: 'To Do',
    in_progress: 'In Progress',
    for_review: 'For Review',
    completed: 'Completed',
};

const PRIORITY_LABELS: Record<BackendTaskPriority, string> = {
    low: 'Low',
    medium: 'Medium',
    high: 'High',
    urgent: 'Urgent',
};

function priorityClass(priority: BackendTaskPriority): string {
    switch (priority) {
        case 'urgent':
            return 'bg-[#102A43] text-white';
        case 'high':
            return 'bg-[#E3ECF6] text-[#102A43]';
        case 'medium':
            return 'border border-[#BCCCDC] bg-white text-[#486581]';
        default:
            return 'border border-[#E3ECF6] bg-[#F7FAFC] text-[#7899B5]';
    }
}

function statusClass(status: BackendTaskStatus): string {
    switch (status) {
        case 'in_progress':
            return 'border-[#BCCCDC] bg-[#E3ECF6] text-[#102A43]';
        case 'for_review':
            return 'border-[#7899B5] bg-white text-[#102A43]';
        case 'completed':
            return 'border-[#B8D8C8] bg-[#E2F2EB] text-[#26634E]';
        default:
            return 'border-[#BCCCDC] bg-[#F7FAFC] text-[#486581]';
    }
}

function formatDueDate(iso: string | null): string {
    if (!iso) return 'No due date';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return iso;
    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
}

export default function MyTasks({
    group = { public_id: 'capstone-4b', name: 'Capstone Group 4B', leader_user_id: 1 },
    tasks: initialTasks = [],
}: MyTasksProps) {
    const [tasks, setTasks] = useState<MyTaskItem[]>(initialTasks);
    const [statusFilter, setStatusFilter] = useState<'all' | BackendTaskStatus>('all');
    const [notice, setNotice] = useState<string | null>(null);

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'My Groups', href: '/groups' },
        { title: group.name, href: `/groups/${group.public_id}` },
        { title: 'My Tasks', href: `/groups/${group.public_id}/my-tasks` },
    ];

    const visibleTasks = statusFilter === 'all' ? tasks : tasks.filter((t) => t.status === statusFilter);

    const handleTransition = (taskId: string, nextStatus: BackendTaskStatus) => {
        const target = tasks.find((t) => t.public_id === taskId);
        setTasks((prev) => prev.map((t) => (t.public_id === taskId ? { ...t, status: nextStatus } : t)));
        if (target) {
            setNotice(`Moved "${target.title}" to ${STATUS_LABELS[nextStatus]}.`);
        }
    };

    const nextTransition = (status: BackendTaskStatus): { next: BackendTaskStatus; label: string } | null => {
        if (status === 'todo') return { next: 'in_progress', label: 'Start Task' };
        if (status === 'in_progress') return { next: 'for_review', label: 'Submit for Review' };
        return null;
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs} backHref={`/groups/${group.public_id}`}>
            <Head title={`${group.name} — My Tasks`} />

            <div className="flex flex-col gap-5 p-3 sm:p-4 md:gap-6 md:p-5 lg:gap-7 lg:p-8">
                <header className="flex flex-col gap-4 border-b border-[#E3ECF6] pb-5 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h1 className="text-[22px] font-semibold tracking-tight text-[#102A43] md:text-[26px]">My Tasks</h1>
                        <p className="mt-1 text-[13px] text-[#486581]">
                            Only tasks assigned to you in {group.name}. Move tasks from To Do to In Progress to For Review.
                        </p>
                    </div>
                    <Link
                        href={`/groups/${group.public_id}`}
                        className="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg border border-[#BCCCDC] bg-white px-4 text-[13px] font-medium text-[#102A43] transition-colors hover:bg-[#E3ECF6]/60 sm:min-h-[40px] sm:w-auto"
                    >
                        <KanbanSquare className="size-4 text-[#7899B5]" />
                        <span>Group Workspace</span>
                    </Link>
                </header>

                {notice && (
                    <div
                        role="status"
                        className="flex items-center justify-between gap-3 rounded-xl border border-[#B8D8C8] bg-[#E2F2EB] px-4 py-3 text-[13px] font-medium text-[#26634E]"
                    >
                        <span className="inline-flex items-center gap-2">
                            <CheckCircle2 className="size-4 shrink-0" />
                            {notice}
                        </span>
                        <button type="button" onClick={() => setNotice(null)} className="cursor-pointer text-[12px] font-medium hover:underline">
                            Dismiss
                        </button>
                    </div>
                )}

                {/* Status Filter Chips (no aggregate counts shown for privacy) */}
                <div role="tablist" aria-label="Filter my tasks by status" className="flex flex-wrap gap-2">
                    {(
                        [
                            ['all', 'All'],
                            ['todo', 'To Do'],
                            ['in_progress', 'In Progress'],
                            ['for_review', 'For Review'],
                            ['completed', 'Completed'],
                        ] as const
                    ).map(([value, label]) => (
                        <button
                            key={value}
                            type="button"
                            role="tab"
                            aria-selected={statusFilter === value}
                            onClick={() => setStatusFilter(value)}
                            className={`min-h-[40px] cursor-pointer rounded-lg px-3.5 text-[12px] font-medium transition-colors sm:min-h-[34px] ${
                                statusFilter === value
                                    ? 'bg-[#102A43] text-white'
                                    : 'border border-[#BCCCDC] bg-white text-[#486581] hover:text-[#102A43]'
                            }`}
                        >
                            {label}
                        </button>
                    ))}
                </div>

                {visibleTasks.length === 0 ? (
                    <div className="flex flex-col items-center justify-center rounded-xl border border-dashed border-[#BCCCDC] bg-[#F7FAFC] px-4 py-12 text-center">
                        <ClipboardList className="size-6 text-[#7899B5]" />
                        <p className="mt-2 text-[14px] font-medium text-[#102A43]">No assigned tasks yet</p>
                        <p className="mt-1 text-[12px] text-[#486581]">Tasks assigned to you in this group will appear here.</p>
                    </div>
                ) : (
                    <ul className="grid grid-cols-1 gap-3 md:grid-cols-2">
                        {visibleTasks.map((task) => {
                            const transition = nextTransition(task.status);
                            return (
                                <li
                                    key={task.public_id}
                                    className="flex flex-col justify-between gap-4 rounded-xl border border-[#BCCCDC] bg-white p-4"
                                >
                                    <div className="flex flex-col gap-2">
                                        <div className="flex items-start justify-between gap-2">
                                            <h2 className="text-[15px] font-semibold text-[#102A43]">{task.title}</h2>
                                            <span
                                                className={`shrink-0 rounded-md px-2 py-0.5 text-[11px] font-medium ${priorityClass(task.priority)}`}
                                            >
                                                {PRIORITY_LABELS[task.priority]}
                                            </span>
                                        </div>

                                        <p className="text-[12px] text-[#486581]">
                                            {task.project.title}
                                            {task.role ? ` · ${task.role.name}` : ''}
                                        </p>

                                        <div className="flex flex-wrap items-center gap-2 pt-1">
                                            <span className={`rounded-md border px-2 py-0.5 text-[11px] font-medium ${statusClass(task.status)}`}>
                                                {STATUS_LABELS[task.status]}
                                            </span>
                                            <span className="inline-flex items-center gap-1 text-[12px] text-[#486581]">
                                                <Calendar className="size-3.5 text-[#7899B5]" />
                                                <span>Due {formatDueDate(task.due_at)}</span>
                                            </span>
                                        </div>
                                    </div>

                                    <div className="flex flex-col gap-2 border-t border-[#E3ECF6] pt-3 sm:flex-row sm:items-center sm:justify-between">
                                        <span className="text-[11px] text-[#7899B5]">
                                            {task.reviewer ? `Reviewer: ${task.reviewer.name}` : 'No reviewer assigned'}
                                        </span>

                                        {transition && (
                                            <button
                                                type="button"
                                                onClick={() => handleTransition(task.public_id, transition.next)}
                                                className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg bg-[#102A43] px-3.5 text-[12px] font-medium text-white transition-colors hover:bg-[#0B1F33] sm:min-h-[36px] sm:w-auto"
                                            >
                                                {transition.label}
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
