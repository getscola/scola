import { ResponsiveModal } from '@/components/responsive-modal';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { AlertCircle, Calendar, CheckCircle2, Plus, ShieldCheck, User } from 'lucide-react';
import { type FormEvent, useState } from 'react';

type BackendStatus = 'todo' | 'in_progress' | 'for_review' | 'completed';
type BackendPriority = 'low' | 'medium' | 'high' | 'urgent';

export interface RoleTaskItem {
    public_id: string;
    title: string;
    description: string | null;
    priority: BackendPriority;
    status: BackendStatus;
    due_at: string | null;
    project: { public_id: string; title: string };
    role: { id: number; name: string } | null;
    assignee: { id: number; name: string; email: string } | null;
    reviewer: { id: number; name: string; email: string } | null;
}

export interface RoleBoardProps {
    group: { public_id: string; name: string; leader_user_id: number };
    role: { id: number; name: string; leader_user_id: number | null };
    tasks: RoleTaskItem[];
    roleMembers?: Array<{ id: number; name: string; email: string }>;
    projects?: Array<{ public_id: string; title: string }>;
    canManageRole?: boolean;
}

const STATUS_LABELS: Record<BackendStatus, string> = {
    todo: 'To Do',
    in_progress: 'In Progress',
    for_review: 'For Review',
    completed: 'Completed',
};

const PRIORITY_LABELS: Record<BackendPriority, string> = {
    low: 'Low',
    medium: 'Medium',
    high: 'High',
    urgent: 'Urgent',
};

function priorityClass(p: BackendPriority): string {
    if (p === 'urgent') return 'bg-[#102A43] text-white';
    if (p === 'high') return 'bg-[#E3ECF6] text-[#102A43]';
    if (p === 'medium') return 'border border-[#BCCCDC] bg-white text-[#486581]';
    return 'border border-[#E3ECF6] bg-[#F7FAFC] text-[#7899B5]';
}

function statusClass(s: BackendStatus): string {
    if (s === 'completed') return 'border-[#B8D8C8] bg-[#E2F2EB] text-[#26634E]';
    if (s === 'for_review') return 'border-[#7899B5] bg-white text-[#102A43]';
    if (s === 'in_progress') return 'border-[#BCCCDC] bg-[#E3ECF6] text-[#102A43]';
    return 'border-[#BCCCDC] bg-[#F7FAFC] text-[#486581]';
}

export default function RoleTasksBoard({
    group,
    role,
    tasks: initialTasks,
    roleMembers = [
        { id: 1, name: 'Alex Rivera', email: 'alex.rivera@university.edu' },
        { id: 2, name: 'M. Santos', email: 'm.santos@university.edu' },
    ],
    projects = [{ public_id: 'prj-1', title: 'Capstone Milestone 1' }],
    canManageRole = true,
}: RoleBoardProps) {
    const [tasks, setTasks] = useState<RoleTaskItem[]>(initialTasks.filter((t) => !t.role || t.role.id === role.id));
    const [statusFilter, setStatusFilter] = useState<'all' | BackendStatus>('all');
    const [notice, setNotice] = useState<string | null>(null);

    // Create Role Task modal
    const [createOpen, setCreateOpen] = useState(false);
    const [newTitle, setNewTitle] = useState('');
    const [newProjectId, setNewProjectId] = useState(projects[0]?.public_id ?? '');
    const [newPriority, setNewPriority] = useState<BackendPriority>('medium');
    const [newAssigneeId, setNewAssigneeId] = useState<number>(roleMembers[0]?.id ?? 1);
    const [newReviewerId, setNewReviewerId] = useState<number>(roleMembers[1]?.id ?? roleMembers[0]?.id ?? 2);
    const [formError, setFormError] = useState<string | null>(null);

    // Reopen modal
    const [reopenTarget, setReopenTarget] = useState<RoleTaskItem | null>(null);
    const [reopenReason, setReopenReason] = useState('');
    const [reopenError, setReopenError] = useState<string | null>(null);

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'My Groups', href: '/groups' },
        { title: group.name, href: `/groups/${group.public_id}` },
        { title: `${role.name} Board`, href: `/groups/${group.public_id}/roles/${role.id}/tasks` },
    ];

    const visibleTasks = statusFilter === 'all' ? tasks : tasks.filter((t) => t.status === statusFilter);

    const handleCreateTask = (e: FormEvent) => {
        e.preventDefault();
        if (!newTitle.trim()) return;
        if (newAssigneeId === newReviewerId) {
            setFormError('Assigned Reviewer cannot be the same person as the Task Assignee.');
            return;
        }
        const assignee = roleMembers.find((m) => m.id === newAssigneeId) ?? null;
        const reviewer = roleMembers.find((m) => m.id === newReviewerId) ?? null;
        const project = projects.find((p) => p.public_id === newProjectId) ?? projects[0];
        const created: RoleTaskItem = {
            public_id: `tsk-${Date.now()}`,
            title: newTitle.trim(),
            description: null,
            priority: newPriority,
            status: 'todo',
            due_at: null,
            project: project ?? { public_id: 'prj-1', title: 'General' },
            role: { id: role.id, name: role.name },
            assignee,
            reviewer,
        };
        setTasks((prev) => [created, ...prev]);
        setNewTitle('');
        setFormError(null);
        setCreateOpen(false);
        setNotice(`Created "${created.title}" under ${role.name}.`);
    };

    const handleApprove = (task: RoleTaskItem) => {
        setTasks((prev) => prev.map((t) => (t.public_id === task.public_id ? { ...t, status: 'completed' } : t)));
        setNotice(`Approved "${task.title}" (Completed).`);
    };

    const handleConfirmReopen = (e: FormEvent) => {
        e.preventDefault();
        if (!reopenTarget) return;
        if (!reopenReason.trim()) {
            setReopenError('A written reason is required to reopen a task.');
            return;
        }
        setTasks((prev) => prev.map((t) => (t.public_id === reopenTarget.public_id ? { ...t, status: 'in_progress' } : t)));
        setNotice(`Reopened "${reopenTarget.title}" to In Progress.`);
        setReopenTarget(null);
        setReopenReason('');
        setReopenError(null);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs} backHref={`/groups/${group.public_id}`}>
            <Head title={`${role.name} Task Board — ${group.name}`} />

            <div className="flex flex-col gap-5 p-3 sm:p-4 md:gap-6 md:p-5 lg:gap-7 lg:p-8">
                <header className="flex flex-col gap-4 border-b border-[#E3ECF6] pb-5 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <div className="mb-1 inline-flex items-center gap-1.5 text-[12px] font-medium text-[#7899B5]">
                            <ShieldCheck className="size-4" />
                            <span>Role-Scoped Task Board</span>
                        </div>
                        <h1 className="text-[22px] font-semibold tracking-tight text-[#102A43] md:text-[26px]">{role.name} Tasks</h1>
                        <p className="mt-1 text-[13px] text-[#486581]">
                            Showing only tasks scoped to the <strong>{role.name}</strong> role in {group.name}. Cross-role tasks are hidden.
                        </p>
                    </div>

                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <Link
                            href={`/groups/${group.public_id}/settings`}
                            className="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg border border-[#BCCCDC] bg-white px-4 text-[13px] font-medium text-[#102A43] hover:bg-[#E3ECF6]/60 sm:min-h-[40px] sm:w-auto"
                        >
                            Members &amp; Roles
                        </Link>
                        {canManageRole && (
                            <button
                                type="button"
                                onClick={() => setCreateOpen(true)}
                                className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white hover:bg-[#0B1F33] sm:min-h-[40px] sm:w-auto"
                            >
                                <Plus className="size-4" />
                                <span>Add Role Task</span>
                            </button>
                        )}
                    </div>
                </header>

                {notice && (
                    <div
                        role="status"
                        className="flex items-center justify-between gap-2 rounded-xl border border-[#B8D8C8] bg-[#E2F2EB] px-4 py-3 text-[13px] font-medium text-[#26634E]"
                    >
                        <span className="inline-flex items-center gap-2">
                            <CheckCircle2 className="size-4 shrink-0" />
                            {notice}
                        </span>
                        <button type="button" onClick={() => setNotice(null)} className="cursor-pointer text-[12px] hover:underline">
                            Dismiss
                        </button>
                    </div>
                )}

                <div role="tablist" aria-label="Filter role tasks by status" className="flex flex-wrap gap-2">
                    {(
                        [
                            ['all', 'All'],
                            ['todo', 'To Do'],
                            ['in_progress', 'In Progress'],
                            ['for_review', 'For Review'],
                            ['completed', 'Completed'],
                        ] as const
                    ).map(([val, lbl]) => (
                        <button
                            key={val}
                            type="button"
                            role="tab"
                            aria-selected={statusFilter === val}
                            onClick={() => setStatusFilter(val)}
                            className={`min-h-[38px] cursor-pointer rounded-lg px-3.5 text-[12px] font-medium sm:min-h-[34px] ${
                                statusFilter === val
                                    ? 'bg-[#102A43] text-white'
                                    : 'border border-[#BCCCDC] bg-white text-[#486581] hover:text-[#102A43]'
                            }`}
                        >
                            {lbl}
                        </button>
                    ))}
                </div>

                {visibleTasks.length === 0 ? (
                    <p className="rounded-xl border border-dashed border-[#BCCCDC] bg-[#F7FAFC] px-4 py-12 text-center text-[13px] text-[#7899B5]">
                        No tasks assigned to {role.name} yet
                    </p>
                ) : (
                    <ul className="grid grid-cols-1 gap-3 md:grid-cols-2">
                        {visibleTasks.map((task) => (
                            <li key={task.public_id} className="flex flex-col justify-between gap-4 rounded-xl border border-[#BCCCDC] bg-white p-4">
                                <div className="flex flex-col gap-2">
                                    <div className="flex items-start justify-between gap-2">
                                        <Link
                                            href={`/groups/${group.public_id}/tasks/${task.public_id}`}
                                            className="text-[15px] font-semibold text-[#102A43] hover:underline"
                                        >
                                            {task.title}
                                        </Link>
                                        <span className={`shrink-0 rounded-md px-2 py-0.5 text-[11px] font-medium ${priorityClass(task.priority)}`}>
                                            {PRIORITY_LABELS[task.priority]}
                                        </span>
                                    </div>
                                    <p className="text-[12px] text-[#486581]">{task.project.title}</p>
                                    <div className="flex flex-wrap items-center gap-2 pt-1 text-[12px]">
                                        <span className={`rounded-md border px-2 py-0.5 text-[11px] font-medium ${statusClass(task.status)}`}>
                                            {STATUS_LABELS[task.status]}
                                        </span>
                                        <span className="inline-flex items-center gap-1 text-[#486581]">
                                            <User className="size-3.5 text-[#7899B5]" />
                                            {task.assignee?.name ?? 'Unassigned'}
                                        </span>
                                        {task.due_at && (
                                            <span className="inline-flex items-center gap-1 text-[#486581]">
                                                <Calendar className="size-3.5 text-[#7899B5]" />
                                                {new Date(task.due_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })}
                                            </span>
                                        )}
                                    </div>
                                </div>

                                {canManageRole && (task.status === 'for_review' || task.status === 'completed') && (
                                    <div className="flex flex-wrap gap-2 border-t border-[#E3ECF6] pt-3">
                                        {task.status === 'for_review' && (
                                            <button
                                                type="button"
                                                onClick={() => handleApprove(task)}
                                                className="inline-flex min-h-[40px] flex-1 cursor-pointer items-center justify-center rounded-lg bg-[#102A43] px-3 text-[12px] font-medium text-white hover:bg-[#0B1F33] sm:min-h-[34px] sm:flex-none"
                                            >
                                                Approve
                                            </button>
                                        )}
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setReopenTarget(task);
                                                setReopenReason('');
                                                setReopenError(null);
                                            }}
                                            className="inline-flex min-h-[40px] flex-1 cursor-pointer items-center justify-center rounded-lg border border-[#D9B8B8] bg-white px-3 text-[12px] font-medium text-[#9B2C2C] hover:bg-[#FDF2F2] sm:min-h-[34px] sm:flex-none"
                                        >
                                            Reopen
                                        </button>
                                    </div>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </div>

            {/* Add Role Task Modal */}
            <ResponsiveModal
                open={createOpen}
                onOpenChange={setCreateOpen}
                title={`Add ${role.name} Task`}
                description={`Assign a member of the ${role.name} role and a separate reviewer.`}
            >
                <form onSubmit={handleCreateTask} className="flex flex-col gap-3.5">
                    {formError && (
                        <div
                            role="alert"
                            className="flex items-start gap-2 rounded-lg border border-[#D9B8B8] bg-[#FDF2F2] px-3 py-2 text-[12px] text-[#7A2020]"
                        >
                            <AlertCircle className="mt-0.5 size-4 shrink-0" />
                            <span>{formError}</span>
                        </div>
                    )}
                    <div className="flex flex-col gap-1.5">
                        <label htmlFor="role-task-title" className="text-[13px] font-medium text-[#102A43]">
                            Task Title
                        </label>
                        <input
                            id="role-task-title"
                            type="text"
                            required
                            value={newTitle}
                            onChange={(e) => setNewTitle(e.target.value)}
                            className="h-11 w-full rounded-lg border border-[#BCCCDC] bg-white px-3 text-[13px] text-[#102A43] sm:h-10"
                        />
                    </div>
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div className="flex flex-col gap-1.5">
                            <label htmlFor="role-task-project" className="text-[13px] font-medium text-[#102A43]">
                                Project
                            </label>
                            <select
                                id="role-task-project"
                                value={newProjectId}
                                onChange={(e) => setNewProjectId(e.target.value)}
                                className="h-11 w-full rounded-lg border border-[#BCCCDC] bg-white px-3 text-[13px] text-[#102A43] sm:h-10"
                            >
                                {projects.map((p) => (
                                    <option key={p.public_id} value={p.public_id}>
                                        {p.title}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="flex flex-col gap-1.5">
                            <label htmlFor="role-task-priority" className="text-[13px] font-medium text-[#102A43]">
                                Priority
                            </label>
                            <select
                                id="role-task-priority"
                                value={newPriority}
                                onChange={(e) => setNewPriority(e.target.value as BackendPriority)}
                                className="h-11 w-full rounded-lg border border-[#BCCCDC] bg-white px-3 text-[13px] text-[#102A43] sm:h-10"
                            >
                                {(['low', 'medium', 'high', 'urgent'] as BackendPriority[]).map((p) => (
                                    <option key={p} value={p}>
                                        {PRIORITY_LABELS[p]}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div className="flex flex-col gap-1.5">
                            <label htmlFor="role-task-assignee" className="text-[13px] font-medium text-[#102A43]">
                                Assignee ({role.name})
                            </label>
                            <select
                                id="role-task-assignee"
                                value={newAssigneeId}
                                onChange={(e) => {
                                    const nextId = Number(e.target.value);
                                    setNewAssigneeId(nextId);
                                    setFormError(null);
                                    if (nextId === newReviewerId) {
                                        const alt = roleMembers.find((m) => m.id !== nextId);
                                        if (alt) setNewReviewerId(alt.id);
                                    }
                                }}
                                className="h-11 w-full rounded-lg border border-[#BCCCDC] bg-white px-3 text-[13px] text-[#102A43] sm:h-10"
                            >
                                {roleMembers.map((m) => (
                                    <option key={m.id} value={m.id}>
                                        {m.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="flex flex-col gap-1.5">
                            <label htmlFor="role-task-reviewer" className="text-[13px] font-medium text-[#102A43]">
                                Reviewer
                            </label>
                            <select
                                id="role-task-reviewer"
                                value={newReviewerId}
                                onChange={(e) => {
                                    setNewReviewerId(Number(e.target.value));
                                    setFormError(null);
                                }}
                                className="h-11 w-full rounded-lg border border-[#BCCCDC] bg-white px-3 text-[13px] text-[#102A43] sm:h-10"
                            >
                                {roleMembers.map((m) => (
                                    <option key={m.id} value={m.id} disabled={m.id === newAssigneeId}>
                                        {m.id === newAssigneeId ? `${m.name} (Assignee)` : m.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>
                    <div className="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            onClick={() => setCreateOpen(false)}
                            className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg border border-[#BCCCDC] bg-white px-4 text-[13px] font-medium text-[#102A43] sm:min-h-[40px] sm:w-auto"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white sm:min-h-[40px] sm:w-auto"
                        >
                            Save Task
                        </button>
                    </div>
                </form>
            </ResponsiveModal>

            {/* Reopen Modal (written reason required) */}
            <ResponsiveModal
                open={reopenTarget !== null}
                onOpenChange={(open) => !open && setReopenTarget(null)}
                title="Reopen Task?"
                description={reopenTarget ? `Provide a written reason for reopening "${reopenTarget.title}".` : undefined}
            >
                <form onSubmit={handleConfirmReopen} className="flex flex-col gap-3">
                    {reopenError && (
                        <div role="alert" className="rounded-lg border border-[#D9B8B8] bg-[#FDF2F2] px-3 py-2 text-[12px] text-[#7A2020]">
                            {reopenError}
                        </div>
                    )}
                    <textarea
                        aria-label="Reopen reason"
                        rows={3}
                        value={reopenReason}
                        onChange={(e) => {
                            setReopenReason(e.target.value);
                            setReopenError(null);
                        }}
                        placeholder="Explain what needs revision..."
                        className="w-full rounded-lg border border-[#BCCCDC] bg-white p-3 text-[13px] text-[#102A43] focus:border-[#102A43] focus:outline-none"
                    />
                    <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            onClick={() => setReopenTarget(null)}
                            className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg border border-[#BCCCDC] bg-white px-4 text-[13px] font-medium text-[#102A43] sm:min-h-[40px] sm:w-auto"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg bg-[#9B2C2C] px-4 text-[13px] font-medium text-white sm:min-h-[40px] sm:w-auto"
                        >
                            Confirm Reopen
                        </button>
                    </div>
                </form>
            </ResponsiveModal>
        </AppLayout>
    );
}
