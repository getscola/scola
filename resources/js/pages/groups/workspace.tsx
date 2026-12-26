import { ResponsiveModal } from '@/components/responsive-modal';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import {
    type CustomRole,
    type GroupProject,
    type ScolaTask,
    type TaskPriority,
    type TaskStatus,
    type WorkspacePermissions,
} from '@/types/scola';
import { Head, Link } from '@inertiajs/react';
import { Calendar, Eye, Filter, Plus, Settings, User } from 'lucide-react';
import { type FormEvent, useMemo, useState } from 'react';

const COLUMNS: TaskStatus[] = ['To Do', 'In Progress', 'For Review', 'Completed'];

interface WorkspaceProps {
    groupId?: string;
    groupName?: string;
    projects?: GroupProject[];
    roles?: CustomRole[];
    initialTasks?: ScolaTask[];
    permissions?: WorkspacePermissions;
}

const DEFAULT_PROJECTS: GroupProject[] = [
    { id: 'prj-1', title: 'Milestone 1: System Architecture', targetDeadline: 'Oct 15', status: 'active' },
    { id: 'prj-2', title: 'Milestone 2: Core API & Auth', targetDeadline: 'Nov 10', status: 'active' },
];

const DEFAULT_ROLES: CustomRole[] = [
    { id: 'role-backend', name: 'Backend', roleLeaderId: 'mem-1' },
    { id: 'role-frontend', name: 'Frontend', roleLeaderId: 'mem-3' },
    { id: 'role-research', name: 'Research', roleLeaderId: 'mem-2' },
];

const DEFAULT_TASKS: ScolaTask[] = [
    {
        id: 'tsk-101',
        title: 'Write Access Request Approval Tests',
        projectId: 'prj-2',
        projectName: 'Milestone 2: Core API & Auth',
        groupId: 'capstone-4b',
        groupName: 'Capstone Group 4B',
        roleId: 'role-backend',
        roleName: 'Backend',
        status: 'To Do',
        priority: 'Urgent',
        dueDate: 'Nov 06',
        assigneeName: 'Alex Rivera',
        reviewerName: 'M. Santos',
        canUpdateStatus: true,
    },
    {
        id: 'tsk-102',
        title: 'Prepare Literature Matrix Summary',
        projectId: 'prj-1',
        projectName: 'Milestone 1: System Architecture',
        groupId: 'capstone-4b',
        groupName: 'Capstone Group 4B',
        roleId: 'role-research',
        roleName: 'Research',
        status: 'To Do',
        priority: 'Medium',
        dueDate: 'Nov 08',
        assigneeName: 'M. Santos',
        reviewerName: 'Alex Rivera',
    },
    {
        id: 'tsk-103',
        title: 'Implement Role-Scoped Task Endpoint',
        projectId: 'prj-2',
        projectName: 'Milestone 2: Core API & Auth',
        groupId: 'capstone-4b',
        groupName: 'Capstone Group 4B',
        roleId: 'role-backend',
        roleName: 'Backend',
        status: 'In Progress',
        priority: 'High',
        dueDate: 'Nov 02',
        assigneeName: 'Alex Rivera',
        reviewerName: 'J. Reyes',
        canUpdateStatus: true,
    },
    {
        id: 'tsk-104',
        title: 'Build Responsive Kanban Filters',
        projectId: 'prj-2',
        projectName: 'Milestone 2: Core API & Auth',
        groupId: 'capstone-4b',
        groupName: 'Capstone Group 4B',
        roleId: 'role-frontend',
        roleName: 'Frontend',
        status: 'In Progress',
        priority: 'Medium',
        dueDate: 'Nov 04',
        assigneeName: 'J. Reyes',
        reviewerName: 'Alex Rivera',
    },
    {
        id: 'tsk-105',
        title: 'Database Schema v2 SQL Migration',
        projectId: 'prj-1',
        projectName: 'Milestone 1: System Architecture',
        groupId: 'capstone-4b',
        groupName: 'Capstone Group 4B',
        roleId: 'role-backend',
        roleName: 'Backend',
        status: 'For Review',
        priority: 'High',
        dueDate: 'Oct 29',
        assigneeName: 'J. Reyes',
        reviewerName: 'Alex Rivera',
        canReview: true,
    },
    {
        id: 'tsk-106',
        title: 'Finalize ERD Foreign Key Constraints',
        projectId: 'prj-1',
        projectName: 'Milestone 1: System Architecture',
        groupId: 'capstone-4b',
        groupName: 'Capstone Group 4B',
        roleId: null,
        roleName: null,
        status: 'Completed',
        priority: 'Low',
        dueDate: 'Oct 14',
        assigneeName: 'Alex Rivera',
        reviewerName: 'M. Santos',
    },
];

const DEFAULT_PERMISSIONS: WorkspacePermissions = {
    actorRole: 'group_leader',
    isGroupLeader: true,
    isRoleLeader: false,
    isReadOnlyViewer: false,
    canCreateTask: true,
    canManageRoles: true,
    canManageInvites: true,
};

function priorityBadgeClass(priority: TaskPriority): string {
    switch (priority) {
        case 'Urgent':
            return 'bg-[#102A43] text-white';
        case 'High':
            return 'bg-[#E3ECF6] text-[#102A43]';
        case 'Medium':
            return 'border border-[#BCCCDC] bg-white text-[#486581]';
        default:
            return 'bg-[#F7FAFC] text-[#7899B5] border border-[#E3ECF6]';
    }
}

function formatGroupTitle(groupId?: string, provided?: string): string {
    if (provided) return provided;
    if (!groupId) return 'Capstone Group 4B';
    if (groupId === 'capstone-4b') return 'Capstone Group 4B';
    if (groupId === 'cs-401') return 'CS-401 Software Eng';
    if (groupId === 'hci-lab') return 'HCI Design Lab';
    return groupId
        .split('-')
        .map((s) => s.charAt(0).toUpperCase() + s.slice(1))
        .join(' ');
}

export default function GroupWorkspace({
    groupId = 'capstone-4b',
    groupName,
    projects = DEFAULT_PROJECTS,
    roles = DEFAULT_ROLES,
    initialTasks = DEFAULT_TASKS,
    permissions = DEFAULT_PERMISSIONS,
}: WorkspaceProps) {
    const resolvedGroupName = formatGroupTitle(groupId, groupName);

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'My Groups', href: '/groups' },
        { title: resolvedGroupName, href: `/groups/${groupId}` },
    ];

    const [tasks, setTasks] = useState<ScolaTask[]>(initialTasks);
    const [selectedProject, setSelectedProject] = useState<string>('all');
    const [selectedRole, setSelectedRole] = useState<string>('all');
    const [selectedStatus, setSelectedStatus] = useState<string>('all');
    const [mobileActiveColumn, setMobileActiveColumn] = useState<TaskStatus>('To Do');

    // Create Task modal (strictly gated by permissions.canCreateTask)
    const [createOpen, setCreateOpen] = useState(false);
    const [newTitle, setNewTitle] = useState('');
    const [newProjectId, setNewProjectId] = useState(projects[0]?.id ?? '');
    const [newRoleId, setNewRoleId] = useState<string>('');
    const [newPriority, setNewPriority] = useState<TaskPriority>('Medium');
    const [newDueDate, setNewDueDate] = useState('Nov 12');
    const [newAssignee, setNewAssignee] = useState('Alex Rivera');

    const filteredTasks = useMemo(() => {
        return tasks.filter((t) => {
            if (selectedProject !== 'all' && t.projectId !== selectedProject) return false;
            if (selectedRole !== 'all') {
                if (selectedRole === 'general' && t.roleId !== null) return false;
                if (selectedRole !== 'general' && t.roleId !== selectedRole) return false;
            }
            if (selectedStatus !== 'all' && t.status !== selectedStatus) return false;
            return true;
        });
    }, [tasks, selectedProject, selectedRole, selectedStatus]);

    const visibleColumns = selectedStatus === 'all' ? COLUMNS : COLUMNS.filter((c) => c === selectedStatus);

    const handleAdvanceStatus = (taskId: string, nextStatus: TaskStatus) => {
        if (permissions.isReadOnlyViewer) return;
        setTasks((prev) => prev.map((t) => (t.id === taskId ? { ...t, status: nextStatus } : t)));
    };

    const handleCreateTask = (e: FormEvent) => {
        e.preventDefault();
        if (!permissions.canCreateTask || !newTitle.trim()) return;
        const proj = projects.find((p) => p.id === newProjectId);
        const role = roles.find((r) => r.id === newRoleId);
        const created: ScolaTask = {
            id: `tsk-${Date.now()}`,
            title: newTitle.trim(),
            projectId: proj?.id ?? 'prj-1',
            projectName: proj?.title ?? 'General Project',
            groupId,
            groupName: resolvedGroupName,
            roleId: role?.id ?? null,
            roleName: role?.name ?? null,
            status: 'To Do',
            priority: newPriority,
            dueDate: newDueDate.trim() || 'TBD',
            assigneeName: newAssignee.trim() || null,
            reviewerName: null,
            canUpdateStatus: true,
        };
        setTasks((prev) => [created, ...prev]);
        setNewTitle('');
        setCreateOpen(false);
    };

    const renderTaskCard = (task: ScolaTask) => {
        const nextStatus: TaskStatus | null =
            task.status === 'To Do'
                ? 'In Progress'
                : task.status === 'In Progress'
                  ? 'For Review'
                  : task.status === 'For Review' && (permissions.isGroupLeader || task.canReview)
                    ? 'Completed'
                    : null;

        return (
            <article
                key={task.id}
                className="flex flex-col gap-3 rounded-xl border border-[#BCCCDC] bg-white p-3.5 transition-colors hover:border-[#7899B5]"
            >
                <div className="flex items-start justify-between gap-2">
                    <span className={`rounded px-2 py-0.5 text-[11px] font-medium ${priorityBadgeClass(task.priority)}`}>
                        {task.priority}
                    </span>
                    {task.roleName && (
                        <span className="rounded border border-[#E3ECF6] bg-[#F7FAFC] px-2 py-0.5 text-[11px] font-medium text-[#486581]">
                            {task.roleName}
                        </span>
                    )}
                </div>

                <div>
                    <h3 className="text-[14px] font-semibold leading-snug text-[#102A43]">{task.title}</h3>
                    <p className="mt-1 truncate text-[12px] text-[#7899B5]">{task.projectName}</p>
                </div>

                <div className="flex flex-wrap items-center justify-between gap-2 border-t border-[#E3ECF6] pt-2.5 text-[12px]">
                    <span className="inline-flex items-center gap-1.5 font-medium text-[#102A43]">
                        <User className="size-3.5 text-[#7899B5]" />
                        <span>{task.assigneeName ?? 'Unassigned'}</span>
                    </span>
                    <span className="inline-flex items-center gap-1 text-[#486581]">
                        <Calendar className="size-3.5 text-[#7899B5]" />
                        <span>{task.dueDate}</span>
                    </span>
                </div>

                {/* Role-gated progression control — hidden for Read-Only Viewers */}
                {!permissions.isReadOnlyViewer && nextStatus && (task.canUpdateStatus || task.canReview || permissions.isGroupLeader) && (
                    <button
                        type="button"
                        onClick={() => handleAdvanceStatus(task.id, nextStatus)}
                        className="mt-0.5 inline-flex min-h-[40px] w-full cursor-pointer items-center justify-center rounded-lg border border-[#BCCCDC] bg-[#F7FAFC] px-3 text-[12px] font-medium text-[#102A43] transition-colors hover:bg-[#E3ECF6] md:min-h-[32px]"
                    >
                        {task.status === 'For Review' ? 'Approve → Completed' : `Move to ${nextStatus}`}
                    </button>
                )}
            </article>
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs} backHref="/groups">
            <Head title={`${resolvedGroupName} — Task Board`} />

            <div className="flex flex-col gap-5 p-3 sm:p-4 md:gap-6 md:p-5 lg:gap-7 lg:p-8">
                {/* Workspace Header */}
                <header className="flex flex-col gap-4 border-b border-[#E3ECF6] pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div className="flex flex-col gap-1.5">
                        {permissions.isGroupLeader && (
                            <span className="w-fit rounded-full bg-[#102A43] px-2.5 py-0.5 text-[11px] font-medium text-white">
                                Group Leader
                            </span>
                        )}
                        <h1 className="text-[22px] font-semibold tracking-tight text-[#102A43] md:text-[26px]">
                            {resolvedGroupName}
                        </h1>
                        <p className="text-[13px] text-[#486581]">
                            Project task board across To Do, In Progress, For Review, and Completed stages.
                        </p>
                    </div>

                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                        {permissions.canManageRoles && (
                            <Link
                                href={`/groups/${groupId}/settings`}
                                className="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg border border-[#BCCCDC] bg-white px-4 text-[13px] font-medium text-[#102A43] transition-colors hover:bg-[#E3ECF6]/60 sm:min-h-[40px] sm:w-auto"
                            >
                                <Settings className="size-4 text-[#7899B5]" />
                                <span>Members &amp; Roles</span>
                            </Link>
                        )}
                        {permissions.canCreateTask && !permissions.isReadOnlyViewer && (
                            <button
                                type="button"
                                onClick={() => setCreateOpen(true)}
                                className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#0B1F33] sm:min-h-[40px] sm:w-auto"
                            >
                                <Plus className="size-4" />
                                <span>New Task</span>
                            </button>
                        )}
                    </div>
                </header>

                {permissions.isReadOnlyViewer && (
                    <div className="flex items-start gap-2.5 rounded-xl border border-[#BCCCDC] bg-[#E3ECF6]/50 px-4 py-3 text-[13px] text-[#102A43]">
                        <Eye className="mt-0.5 size-4 shrink-0 text-[#7899B5]" />
                        <span>
                            <strong>Read-Only Viewer Mode:</strong> You have approved read-only access to this board. Task editing and status mutations are disabled.
                        </span>
                    </div>
                )}

                {/* Filter Bar (Project, Role, Status) */}
                <section aria-label="Task filters" className="flex flex-col gap-3 rounded-xl border border-[#BCCCDC] bg-[#F7FAFC] p-3.5 md:flex-row md:flex-wrap md:items-center md:justify-between">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="inline-flex items-center gap-1.5 text-[12px] font-semibold text-[#486581]">
                            <Filter className="size-3.5 text-[#7899B5]" />
                            <span>Role:</span>
                        </span>
                        <button
                            type="button"
                            onClick={() => setSelectedRole('all')}
                            className={`min-h-[36px] cursor-pointer rounded-lg px-3 text-[12px] font-medium transition-colors ${
                                selectedRole === 'all'
                                    ? 'bg-[#102A43] text-white'
                                    : 'border border-[#BCCCDC] bg-white text-[#486581] hover:text-[#102A43]'
                            }`}
                        >
                            All Roles
                        </button>
                        {roles.map((r) => (
                            <button
                                key={r.id}
                                type="button"
                                onClick={() => setSelectedRole(r.id)}
                                className={`min-h-[36px] cursor-pointer rounded-lg px-3 text-[12px] font-medium transition-colors ${
                                    selectedRole === r.id
                                        ? 'bg-[#102A43] text-white'
                                        : 'border border-[#BCCCDC] bg-white text-[#486581] hover:text-[#102A43]'
                                }`}
                            >
                                {r.name}
                            </button>
                        ))}
                        <button
                            type="button"
                            onClick={() => setSelectedRole('general')}
                            className={`min-h-[36px] cursor-pointer rounded-lg px-3 text-[12px] font-medium transition-colors ${
                                selectedRole === 'general'
                                    ? 'bg-[#102A43] text-white'
                                    : 'border border-[#BCCCDC] bg-white text-[#486581] hover:text-[#102A43]'
                            }`}
                        >
                            General
                        </button>
                    </div>

                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <select
                            aria-label="Filter by project"
                            value={selectedProject}
                            onChange={(e) => setSelectedProject(e.target.value)}
                            className="h-11 w-full rounded-lg border border-[#BCCCDC] bg-white px-3 text-[12px] font-medium text-[#102A43] focus:border-[#102A43] focus:outline-none sm:h-9 sm:w-auto"
                        >
                            <option value="all">All Projects</option>
                            {projects.map((p) => (
                                <option key={p.id} value={p.id}>
                                    {p.title}
                                </option>
                            ))}
                        </select>

                        <select
                            aria-label="Filter by status"
                            value={selectedStatus}
                            onChange={(e) => {
                                const val = e.target.value;
                                setSelectedStatus(val);
                                if (val !== 'all') setMobileActiveColumn(val as TaskStatus);
                            }}
                            className="h-11 w-full rounded-lg border border-[#BCCCDC] bg-white px-3 text-[12px] font-medium text-[#102A43] focus:border-[#102A43] focus:outline-none sm:h-9 sm:w-auto"
                        >
                            <option value="all">All Statuses</option>
                            {COLUMNS.map((status) => (
                                <option key={status} value={status}>
                                    {status}
                                </option>
                            ))}
                        </select>
                    </div>
                </section>

                {/* Mobile (<md): Horizontally Scrollable Status Tabs + Stacked List */}
                <div className="flex flex-col gap-4 md:hidden">
                    <div className="-mx-3 flex gap-2 overflow-x-auto px-3 pb-1" role="tablist" aria-label="Task status columns">
                        {COLUMNS.map((col) => {
                            const count = filteredTasks.filter((t) => t.status === col).length;
                            const isActive = mobileActiveColumn === col;
                            return (
                                <button
                                    key={col}
                                    type="button"
                                    role="tab"
                                    aria-selected={isActive}
                                    onClick={() => setMobileActiveColumn(col)}
                                    className={`inline-flex min-h-[44px] shrink-0 cursor-pointer items-center gap-2 rounded-lg px-3.5 text-[13px] font-medium transition-colors ${
                                        isActive
                                            ? 'bg-[#102A43] text-white'
                                            : 'border border-[#BCCCDC] bg-white text-[#486581]'
                                    }`}
                                >
                                    <span>{col}</span>
                                    <span
                                        className={`rounded-full px-1.5 py-0.5 text-[11px] font-semibold ${
                                            isActive ? 'bg-white/20 text-white' : 'bg-[#E3ECF6] text-[#102A43]'
                                        }`}
                                    >
                                        {count}
                                    </span>
                                </button>
                            );
                        })}
                    </div>

                    <div className="flex flex-col gap-3">
                        {filteredTasks.filter((t) => t.status === mobileActiveColumn).length === 0 ? (
                            <div className="rounded-xl border border-dashed border-[#BCCCDC] bg-[#F7FAFC] px-4 py-10 text-center">
                                <p className="text-[13px] font-medium text-[#102A43]">No tasks in {mobileActiveColumn}</p>
                                <p className="mt-1 text-[12px] text-[#486581]">Try adjusting your project or role filter.</p>
                            </div>
                        ) : (
                            filteredTasks.filter((t) => t.status === mobileActiveColumn).map(renderTaskCard)
                        )}
                    </div>
                </div>

                {/* Tablet (2x2 Grid) & Desktop (4 Columns Side-by-Side) */}
                <div className="hidden gap-4 md:grid md:grid-cols-2 xl:grid-cols-4">
                    {visibleColumns.map((col) => {
                        const colTasks = filteredTasks.filter((t) => t.status === col);
                        return (
                            <section
                                key={col}
                                className="flex flex-col gap-3 rounded-xl border border-[#BCCCDC] bg-[#F7FAFC] p-3.5"
                            >
                                <div className="flex items-center justify-between border-b border-[#E3ECF6] pb-2.5">
                                    <h2 className="text-[13px] font-semibold tracking-tight text-[#102A43]">{col}</h2>
                                    <span className="rounded-full bg-[#E3ECF6] px-2 py-0.5 text-[11px] font-semibold text-[#102A43]">
                                        {colTasks.length}
                                    </span>
                                </div>

                                {colTasks.length === 0 ? (
                                    <div className="rounded-lg border border-dashed border-[#BCCCDC] bg-white/70 px-3 py-8 text-center">
                                        <p className="text-[12px] font-medium text-[#7899B5]">No tasks here</p>
                                    </div>
                                ) : (
                                    <div className="flex flex-col gap-3">{colTasks.map(renderTaskCard)}</div>
                                )}
                            </section>
                        );
                    })}
                </div>
            </div>

            {/* Create Task Modal (Leader / Role Leader only) */}
            <ResponsiveModal
                open={createOpen}
                onOpenChange={setCreateOpen}
                title="Create Task"
                description="Assign a single member and optional custom role. Role Leaders are scoped to roles they lead."
            >
                <form onSubmit={handleCreateTask} className="flex flex-col gap-3.5">
                    <div className="flex flex-col gap-1.5">
                        <label htmlFor="task-title" className="text-[13px] font-medium text-[#102A43]">
                            Task Title
                        </label>
                        <input
                            id="task-title"
                            type="text"
                            required
                            value={newTitle}
                            onChange={(e) => setNewTitle(e.target.value)}
                            placeholder="e.g. Implement OAuth Callback Tests"
                            className="h-11 w-full rounded-lg border border-[#BCCCDC] bg-white px-3 text-[13px] text-[#102A43] focus:border-[#102A43] focus:outline-none sm:h-10"
                        />
                    </div>

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div className="flex flex-col gap-1.5">
                            <label htmlFor="task-project" className="text-[13px] font-medium text-[#102A43]">
                                Project
                            </label>
                            <select
                                id="task-project"
                                value={newProjectId}
                                onChange={(e) => setNewProjectId(e.target.value)}
                                className="h-11 w-full rounded-lg border border-[#BCCCDC] bg-white px-3 text-[13px] text-[#102A43] focus:border-[#102A43] focus:outline-none sm:h-10"
                            >
                                {projects.map((p) => (
                                    <option key={p.id} value={p.id}>
                                        {p.title}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="flex flex-col gap-1.5">
                            <label htmlFor="task-role" className="text-[13px] font-medium text-[#102A43]">
                                Custom Role (Optional)
                            </label>
                            <select
                                id="task-role"
                                value={newRoleId}
                                onChange={(e) => setNewRoleId(e.target.value)}
                                className="h-11 w-full rounded-lg border border-[#BCCCDC] bg-white px-3 text-[13px] text-[#102A43] focus:border-[#102A43] focus:outline-none sm:h-10"
                            >
                                <option value="">General Group Task</option>
                                {roles.map((r) => (
                                    <option key={r.id} value={r.id}>
                                        {r.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div className="flex flex-col gap-1.5">
                            <label htmlFor="task-assignee" className="text-[13px] font-medium text-[#102A43]">
                                Single Assignee
                            </label>
                            <input
                                id="task-assignee"
                                type="text"
                                value={newAssignee}
                                onChange={(e) => setNewAssignee(e.target.value)}
                                className="h-11 w-full rounded-lg border border-[#BCCCDC] bg-white px-3 text-[13px] text-[#102A43] focus:border-[#102A43] focus:outline-none sm:h-10"
                            />
                        </div>

                        <div className="flex flex-col gap-1.5">
                            <label htmlFor="task-priority" className="text-[13px] font-medium text-[#102A43]">
                                Priority
                            </label>
                            <select
                                id="task-priority"
                                value={newPriority}
                                onChange={(e) => setNewPriority(e.target.value as TaskPriority)}
                                className="h-11 w-full rounded-lg border border-[#BCCCDC] bg-white px-3 text-[13px] text-[#102A43] focus:border-[#102A43] focus:outline-none sm:h-10"
                            >
                                {(['Low', 'Medium', 'High', 'Urgent'] as TaskPriority[]).map((p) => (
                                    <option key={p} value={p}>
                                        {p}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="flex flex-col gap-1.5">
                            <label htmlFor="task-due" className="text-[13px] font-medium text-[#102A43]">
                                Due Date
                            </label>
                            <input
                                id="task-due"
                                type="text"
                                value={newDueDate}
                                onChange={(e) => setNewDueDate(e.target.value)}
                                placeholder="Nov 12"
                                className="h-11 w-full rounded-lg border border-[#BCCCDC] bg-white px-3 text-[13px] text-[#102A43] focus:border-[#102A43] focus:outline-none sm:h-10"
                            />
                        </div>
                    </div>

                    <div className="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            onClick={() => setCreateOpen(false)}
                            className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg border border-[#BCCCDC] bg-white px-4 text-[13px] font-medium text-[#102A43] hover:bg-[#E3ECF6]/60 sm:min-h-[40px] sm:w-auto"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white hover:bg-[#0B1F33] sm:min-h-[40px] sm:w-auto"
                        >
                            Save Task
                        </button>
                    </div>
                </form>
            </ResponsiveModal>
        </AppLayout>
    );
}
