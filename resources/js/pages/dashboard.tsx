import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { type GroupSummary, type PendingReviewItem, type ScolaTask, type TaskPriority, type TaskStatus } from '@/types/scola';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, Bell, CheckCircle2, ClipboardList, FolderKanban } from 'lucide-react';
import { useState } from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];

interface DashboardProps {
    assignedTasks?: ScolaTask[];
    pendingReviews?: PendingReviewItem[];
    activeGroups?: GroupSummary[];
    unreadAlertsCount?: number;
}

const DEFAULT_ASSIGNED_TASKS: ScolaTask[] = [
    {
        id: 'tsk-01',
        title: 'Draft Chapter 2 Methodology',
        projectId: 'prj-01',
        projectName: 'Thesis Proposal',
        groupId: 'capstone-4b',
        groupName: 'Capstone Group 4B',
        roleId: 'role-research',
        roleName: 'Research',
        status: 'In Progress',
        priority: 'High',
        dueDate: 'Oct 18',
        assigneeName: 'You',
        reviewerName: 'M. Santos',
    },
    {
        id: 'tsk-02',
        title: 'Implement Auth Middleware',
        projectId: 'prj-02',
        projectName: 'SCOLA MVP',
        groupId: 'cs-401',
        groupName: 'CS-401 Software Eng',
        roleId: 'role-backend',
        roleName: 'Backend',
        status: 'To Do',
        priority: 'Medium',
        dueDate: 'Oct 20',
        assigneeName: 'You',
        reviewerName: 'J. Reyes',
    },
    {
        id: 'tsk-03',
        title: 'Prepare Midterm Usability Slides',
        projectId: 'prj-03',
        projectName: 'HCI Deck',
        groupId: 'hci-lab',
        groupName: 'HCI Design Lab',
        roleId: null,
        roleName: null,
        status: 'For Review',
        priority: 'Low',
        dueDate: 'Oct 22',
        assigneeName: 'You',
        reviewerName: 'M. Santos',
    },
];

const DEFAULT_PENDING_REVIEWS: PendingReviewItem[] = [
    {
        id: 'rev-01',
        taskTitle: 'Database Schema v2 SQL',
        submittedBy: 'J. Reyes',
        groupName: 'Capstone Group 4B',
        groupId: 'capstone-4b',
        submittedAt: '2h ago',
        batchVersion: 'v2',
    },
    {
        id: 'rev-02',
        taskTitle: 'User Interview Script',
        submittedBy: 'M. Santos',
        groupName: 'HCI Design Lab',
        groupId: 'hci-lab',
        submittedAt: 'Yesterday',
        batchVersion: 'v1',
    },
];

const DEFAULT_GROUPS: GroupSummary[] = [
    {
        id: 'capstone-4b',
        name: 'Capstone Group 4B',
        isLeader: true,
        roleLabel: 'Group Leader',
        status: 'active',
        updatedAt: 'Active today',
    },
    {
        id: 'cs-401',
        name: 'CS-401 Software Eng',
        isLeader: false,
        roleLabel: 'Role Leader',
        status: 'active',
        updatedAt: 'Updated 2d ago',
    },
    {
        id: 'hci-lab',
        name: 'HCI Design Lab',
        isLeader: false,
        roleLabel: 'Member',
        status: 'active',
        updatedAt: 'Updated 4d ago',
    },
];

function statusStyle(status: TaskStatus): string {
    switch (status) {
        case 'In Progress':
            return 'border-[#BCCCDC] bg-[#E3ECF6] text-[#102A43]';
        case 'For Review':
            return 'border-[#D9C7A3] bg-[#FBF6EC] text-[#7A5410]';
        case 'Completed':
            return 'border-[#B7DFCE] bg-[#EAF6F0] text-[#1D5B45]';
        default:
            return 'border-[#BCCCDC] bg-[#F7FAFC] text-[#486581]';
    }
}

function priorityStyle(priority: TaskPriority): string {
    switch (priority) {
        case 'Urgent':
            return 'bg-[#102A43] text-white';
        case 'High':
            return 'bg-[#E3ECF6] text-[#102A43]';
        default:
            return 'bg-[#F7FAFC] text-[#486581] border border-[#E3ECF6]';
    }
}

export default function Dashboard({
    assignedTasks: initialAssignedTasks = DEFAULT_ASSIGNED_TASKS,
    pendingReviews = DEFAULT_PENDING_REVIEWS,
    activeGroups = DEFAULT_GROUPS,
    unreadAlertsCount = 3,
}: DashboardProps) {
    const { auth } = usePage<SharedData>().props;
    const firstName = auth?.user?.name?.split(' ')[0] || 'Student';
    const [assignedTasks, setAssignedTasks] = useState<ScolaTask[]>(initialAssignedTasks);
    const [statusNotice, setStatusNotice] = useState<string | null>(null);

    const handleQuickStatus = (taskId: string, nextStatus: TaskStatus) => {
        const target = assignedTasks.find((t) => t.id === taskId);
        setAssignedTasks((prev) => prev.map((t) => (t.id === taskId ? { ...t, status: nextStatus } : t)));
        if (target) {
            setStatusNotice(`Moved "${target.title}" to ${nextStatus}.`);
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Dashboard" />

            <div className="flex flex-col gap-5 p-3 sm:p-4 md:gap-6 md:p-5 lg:gap-7 lg:p-8">
                {/* Editorial Greeting & Quick Action */}
                <header className="flex flex-col gap-4 border-b border-[#E3ECF6] pb-5 sm:flex-row sm:items-end sm:justify-between">
                    <div className="flex flex-col gap-1.5">
                        <h1 className="text-[22px] font-semibold tracking-tight text-[#102A43] md:text-[26px]">Welcome back, {firstName}</h1>
                        <p className="text-[13px] text-[#486581]">
                            Your assigned tasks, pending reviews, and unread alerts across your active groups.
                        </p>
                    </div>

                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <Link
                            href="/notifications"
                            className="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg border border-[#BCCCDC] bg-white px-4 text-[13px] font-medium text-[#102A43] transition-colors hover:bg-[#E3ECF6]/50 sm:min-h-[40px] sm:w-auto"
                        >
                            <Bell className="size-4 text-[#7899B5]" />
                            <span>Unread Alerts</span>
                            <span className="rounded-full bg-[#102A43] px-2 py-0.5 text-[11px] font-semibold text-white">{unreadAlertsCount}</span>
                        </Link>
                        <Link
                            href="/groups"
                            className="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#0B1F33] sm:min-h-[40px] sm:w-auto"
                        >
                            <FolderKanban className="size-4" />
                            <span>My Groups</span>
                        </Link>
                    </div>
                </header>

                {/* Personal Summary Strip — strictly personal counts, zero peer comparisons */}
                <section aria-label="Personal summary" className="grid grid-cols-1 gap-3 md:grid-cols-3 md:gap-4">
                    <div className="flex items-center justify-between rounded-xl border border-[#BCCCDC] bg-white p-4">
                        <div>
                            <p className="text-[12px] font-medium text-[#486581]">My Assigned Tasks</p>
                            <p className="mt-1 text-[24px] font-semibold tracking-tight text-[#102A43]">{assignedTasks.length}</p>
                        </div>
                        <div className="flex size-10 items-center justify-center rounded-lg bg-[#E3ECF6] text-[#102A43]">
                            <ClipboardList className="size-5" />
                        </div>
                    </div>

                    <div className="flex items-center justify-between rounded-xl border border-[#BCCCDC] bg-white p-4">
                        <div>
                            <p className="text-[12px] font-medium text-[#486581]">My Pending Reviews</p>
                            <p className="mt-1 text-[24px] font-semibold tracking-tight text-[#102A43]">{pendingReviews.length}</p>
                        </div>
                        <div className="flex size-10 items-center justify-center rounded-lg bg-[#E3ECF6] text-[#102A43]">
                            <CheckCircle2 className="size-5" />
                        </div>
                    </div>

                    <div className="flex items-center justify-between rounded-xl border border-[#BCCCDC] bg-white p-4">
                        <div>
                            <p className="text-[12px] font-medium text-[#486581]">Unread Alerts</p>
                            <p className="mt-1 text-[24px] font-semibold tracking-tight text-[#102A43]">{unreadAlertsCount}</p>
                        </div>
                        <div className="flex size-10 items-center justify-center rounded-lg bg-[#E3ECF6] text-[#102A43]">
                            <Bell className="size-5" />
                        </div>
                    </div>
                </section>

                {/* Main 2-Column Grid (Desktop & Tablet) / Vertical Stack (Mobile) */}
                <div className="grid grid-cols-1 items-start gap-5 md:grid-cols-12 md:gap-6">
                    {/* Left Column: My Assigned Tasks */}
                    <section className="flex flex-col gap-4 rounded-xl border border-[#BCCCDC] bg-white p-4 md:col-span-7 md:p-5">
                        <div className="flex items-center justify-between gap-2 border-b border-[#E3ECF6] pb-3">
                            <div>
                                <h2 className="text-[15px] font-semibold text-[#102A43]">My Assigned Tasks</h2>
                                <p className="text-[12px] text-[#7899B5]">Strictly your own tasks across groups</p>
                            </div>
                            <span className="rounded-md bg-[#E3ECF6] px-2.5 py-1 text-[11px] font-medium text-[#102A43]">Private view</span>
                        </div>

                        {statusNotice && (
                            <div
                                role="status"
                                className="rounded-lg border border-[#B8D8C8] bg-[#E2F2EB] px-3 py-2 text-[12px] font-medium text-[#26634E]"
                            >
                                {statusNotice}
                            </div>
                        )}

                        {assignedTasks.length === 0 ? (
                            <div className="flex flex-col items-center justify-center rounded-lg border border-dashed border-[#BCCCDC] bg-[#F7FAFC] px-4 py-10 text-center">
                                <ClipboardList className="size-6 text-[#7899B5]" />
                                <p className="mt-2 text-[14px] font-medium text-[#102A43]">No assigned tasks yet</p>
                                <p className="mt-1 text-[12px] text-[#486581]">
                                    Tasks assigned to you by a Group Leader or Role Leader will appear here.
                                </p>
                            </div>
                        ) : (
                            <ul className="flex flex-col divide-y divide-[#E3ECF6]">
                                {assignedTasks.map((task) => {
                                    const nextStep: { status: TaskStatus; label: string } | null =
                                        task.status === 'To Do'
                                            ? { status: 'In Progress', label: 'Start Task' }
                                            : task.status === 'In Progress'
                                              ? { status: 'For Review', label: 'Submit for Review' }
                                              : null;

                                    return (
                                        <li key={task.id} className="flex flex-col gap-2.5 py-3 first:pt-0 last:pb-0">
                                            <Link
                                                href={`/groups/${task.groupId}/my-tasks`}
                                                className="group flex flex-col gap-2 rounded-lg p-1.5 transition-colors hover:bg-[#E3ECF6]/40 sm:flex-row sm:items-center sm:justify-between"
                                            >
                                                <div className="min-w-0">
                                                    <p className="truncate text-[14px] font-medium text-[#102A43] group-hover:underline">
                                                        {task.title}
                                                    </p>
                                                    <p className="mt-0.5 text-[12px] text-[#486581]">
                                                        {task.groupName} · {task.projectName}
                                                        {task.roleName ? ` · ${task.roleName}` : ''}
                                                    </p>
                                                </div>
                                                <div className="flex shrink-0 flex-wrap items-center gap-2">
                                                    <span
                                                        className={`rounded-md px-2 py-0.5 text-[11px] font-medium ${priorityStyle(task.priority)}`}
                                                    >
                                                        {task.priority}
                                                    </span>
                                                    <span
                                                        className={`rounded-md border px-2 py-0.5 text-[11px] font-medium ${statusStyle(task.status)}`}
                                                    >
                                                        {task.status}
                                                    </span>
                                                    <span className="text-[12px] font-medium text-[#486581]">Due {task.dueDate}</span>
                                                </div>
                                            </Link>

                                            {nextStep && (
                                                <div className="flex justify-end">
                                                    <button
                                                        type="button"
                                                        onClick={() => handleQuickStatus(task.id, nextStep.status)}
                                                        className="inline-flex min-h-[40px] w-full cursor-pointer items-center justify-center rounded-lg border border-[#BCCCDC] bg-[#F7FAFC] px-3 text-[12px] font-medium text-[#102A43] transition-colors hover:bg-[#E3ECF6] sm:min-h-[32px] sm:w-auto"
                                                    >
                                                        {nextStep.label}
                                                    </button>
                                                </div>
                                            )}
                                        </li>
                                    );
                                })}
                            </ul>
                        )}
                    </section>

                    {/* Right Column: My Pending Reviews + Quick Group Jump */}
                    <div className="flex flex-col gap-5 md:col-span-5">
                        <section className="flex flex-col gap-4 rounded-xl border border-[#BCCCDC] bg-white p-4 md:p-5">
                            <div className="flex items-center justify-between border-b border-[#E3ECF6] pb-3">
                                <div>
                                    <h2 className="text-[15px] font-semibold text-[#102A43]">My Pending Reviews</h2>
                                    <p className="text-[12px] text-[#7899B5]">Submissions awaiting your decision</p>
                                </div>
                            </div>

                            {pendingReviews.length === 0 ? (
                                <div className="rounded-lg border border-dashed border-[#BCCCDC] bg-[#F7FAFC] px-4 py-8 text-center">
                                    <p className="text-[13px] font-medium text-[#102A43]">No pending reviews</p>
                                    <p className="mt-1 text-[12px] text-[#486581]">You are all caught up on assigned task reviews.</p>
                                </div>
                            ) : (
                                <ul className="flex flex-col divide-y divide-[#E3ECF6]">
                                    {pendingReviews.map((review) => (
                                        <li
                                            key={review.id}
                                            className="flex flex-col gap-3 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                                        >
                                            <div className="min-w-0">
                                                <div className="flex items-center gap-2">
                                                    <p className="truncate text-[13px] font-semibold text-[#102A43]">{review.taskTitle}</p>
                                                    <span className="rounded bg-[#E3ECF6] px-1.5 py-0.5 text-[10px] font-semibold text-[#102A43]">
                                                        {review.batchVersion}
                                                    </span>
                                                </div>
                                                <p className="mt-0.5 text-[12px] text-[#486581]">
                                                    {review.submittedBy} · {review.groupName} · {review.submittedAt}
                                                </p>
                                            </div>
                                            <Link
                                                href={`/groups/${review.groupId}`}
                                                className="inline-flex min-h-[44px] w-full shrink-0 items-center justify-center gap-1.5 rounded-lg border border-[#BCCCDC] bg-white px-3 text-[12px] font-medium text-[#102A43] transition-colors hover:bg-[#E3ECF6] sm:min-h-[34px] sm:w-auto"
                                            >
                                                <span>Review</span>
                                                <ArrowRight className="size-3.5" />
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </section>

                        <section className="flex flex-col gap-3 rounded-xl border border-[#BCCCDC] bg-white p-4 md:p-5">
                            <div className="flex items-center justify-between border-b border-[#E3ECF6] pb-3">
                                <h2 className="text-[15px] font-semibold text-[#102A43]">Active Groups</h2>
                                <Link href="/groups" className="text-[12px] font-semibold text-[#102A43] hover:underline">
                                    View all
                                </Link>
                            </div>

                            {activeGroups.length === 0 ? (
                                <p className="py-4 text-center text-[13px] text-[#486581]">No active groups</p>
                            ) : (
                                <ul className="flex flex-col divide-y divide-[#E3ECF6]">
                                    {activeGroups.map((group) => (
                                        <li key={group.id} className="flex items-center justify-between gap-2 py-2.5 first:pt-0 last:pb-0">
                                            <div className="min-w-0">
                                                <p className="truncate text-[13px] font-medium text-[#102A43]">{group.name}</p>
                                                <p className="text-[11px] text-[#7899B5]">{group.roleLabel}</p>
                                            </div>
                                            <Link
                                                href={`/groups/${group.id}`}
                                                className="inline-flex min-h-[36px] items-center gap-1 rounded-lg px-2.5 text-[12px] font-semibold text-[#102A43] hover:bg-[#E3ECF6]"
                                            >
                                                <span>Open</span>
                                                <ArrowRight className="size-3.5" />
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </section>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
