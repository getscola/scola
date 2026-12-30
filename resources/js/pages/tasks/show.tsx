import { TaskFileUploader } from '@/components/task-file-uploader';
import AppLayout from '@/layouts/app-layout';
import { formatBytes } from '@/lib/submissions';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { Calendar, Download, Eye, FileText, History, UploadCloud, User } from 'lucide-react';
import { useMemo, useState } from 'react';

type BackendStatus = 'todo' | 'in_progress' | 'for_review' | 'completed';
type BackendPriority = 'low' | 'medium' | 'high' | 'urgent';

export interface SubmissionEntry {
    public_id: string;
    version: number;
    original_name: string;
    mime_type: string;
    size_bytes: number;
    uploader: {
        id: number;
        name: string;
        email: string;
    } | null;
    created_at: string | null;
}

export interface TaskDetailProps {
    group: {
        public_id: string;
        name: string;
        leader_user_id: number;
    };
    project: {
        public_id: string;
        title: string;
        status: string;
    };
    task: {
        public_id: string;
        title: string;
        description: string | null;
        priority: BackendPriority;
        status: BackendStatus;
        due_at: string | null;
        role: { id: number; name: string } | null;
        assignee: { id: number; name: string; email: string } | null;
        reviewer: { id: number; name: string; email: string } | null;
    };
    submissions: SubmissionEntry[];
    is_read_only_viewer?: boolean;
    can_review?: boolean;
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

function priorityClass(priority: BackendPriority): string {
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

function statusClass(status: BackendStatus): string {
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

function formatDate(iso: string | null, includeTime = false): string {
    if (!iso) return 'No deadline set';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return iso;
    return includeTime
        ? d.toLocaleString('en-US', { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' })
        : d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}

export default function TaskShow({ group, project, task, submissions, is_read_only_viewer = false }: TaskDetailProps) {
    const { errors: pageErrors } = usePage<SharedData>().props;
    const [processing, setProcessing] = useState(false);

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'My Groups', href: '/groups' },
        { title: group.name, href: `/groups/${group.public_id}` },
        { title: task.title, href: `/groups/${group.public_id}/tasks/${task.public_id}` },
    ];

    // Group submissions by version descending (latest first)
    const groupedVersions = useMemo(() => {
        const map = new Map<number, SubmissionEntry[]>();
        for (const entry of submissions) {
            const existing = map.get(entry.version) ?? [];
            existing.push(entry);
            map.set(entry.version, existing);
        }
        return Array.from(map.entries()).sort((a, b) => b[0] - a[0]);
    }, [submissions]);

    const latestVersion = groupedVersions[0]?.[0] ?? null;

    const serverErrors = useMemo(() => {
        if (!pageErrors) return [];
        return Object.entries(pageErrors)
            .filter(([key]) => key === 'files' || key.startsWith('files.'))
            .map(([, msg]) => String(msg));
    }, [pageErrors]);

    const handleUpload = (files: File[]) => {
        setProcessing(true);
        router.post(
            `/groups/${group.public_id}/tasks/${task.public_id}/submissions`,
            { files },
            {
                forceFormData: true,
                preserveScroll: true,
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs} backHref={`/groups/${group.public_id}`}>
            <Head title={`${task.title} — ${group.name}`} />

            <div className="flex flex-col gap-5 p-3 sm:p-4 md:gap-6 md:p-5 lg:gap-7 lg:p-8">
                {/* Header */}
                <header className="flex flex-col gap-3 border-b border-[#E3ECF6] pb-5">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className={`rounded-md px-2.5 py-0.5 text-[11px] font-medium ${priorityClass(task.priority)}`}>
                            {PRIORITY_LABELS[task.priority]}
                        </span>
                        <span className={`rounded-md border px-2.5 py-0.5 text-[11px] font-medium ${statusClass(task.status)}`}>
                            {STATUS_LABELS[task.status]}
                        </span>
                        {task.role && (
                            <span className="rounded-md border border-[#E3ECF6] bg-[#F7FAFC] px-2.5 py-0.5 text-[11px] font-medium text-[#486581]">
                                {task.role.name}
                            </span>
                        )}
                    </div>

                    <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h1 className="text-[22px] font-semibold tracking-tight text-[#102A43] md:text-[26px]">{task.title}</h1>
                            <p className="mt-1 text-[13px] text-[#486581]">
                                {group.name} · {project.title}
                            </p>
                        </div>

                        <Link
                            href={`/groups/${group.public_id}/my-tasks`}
                            className="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg border border-[#BCCCDC] bg-white px-4 text-[13px] font-medium text-[#102A43] transition-colors hover:bg-[#E3ECF6]/60 sm:min-h-[40px] sm:w-auto"
                        >
                            Back to My Tasks
                        </Link>
                    </div>
                </header>

                {is_read_only_viewer && (
                    <div className="flex items-start gap-2.5 rounded-xl border border-[#BCCCDC] bg-[#E3ECF6]/50 px-4 py-3 text-[13px] text-[#102A43]">
                        <Eye className="mt-0.5 size-4 shrink-0 text-[#7899B5]" />
                        <span>
                            <strong>Read-Only View:</strong> You can inspect task details and download authorized submissions, but file uploads are
                            disabled.
                        </span>
                    </div>
                )}

                <div className="grid grid-cols-1 items-start gap-5 lg:grid-cols-12 lg:gap-6">
                    {/* Left Column: Description & Versioned Submission History */}
                    <div className="flex flex-col gap-5 lg:col-span-8">
                        <section className="rounded-xl border border-[#BCCCDC] bg-white p-4 md:p-5">
                            <h2 className="border-b border-[#E3ECF6] pb-3 text-[15px] font-semibold text-[#102A43]">Task Description</h2>
                            <p className="mt-3 text-[13px] leading-relaxed whitespace-pre-wrap text-[#486581]">
                                {task.description?.trim() || 'No description provided for this task.'}
                            </p>
                        </section>

                        {!is_read_only_viewer && (
                            <section className="rounded-xl border border-[#BCCCDC] bg-white p-4 md:p-5">
                                <div className="mb-3 flex items-center gap-2 border-b border-[#E3ECF6] pb-3">
                                    <UploadCloud className="size-4 text-[#7899B5]" aria-hidden="true" />
                                    <h2 className="text-[15px] font-semibold text-[#102A43]">Upload New Submission Batch</h2>
                                </div>
                                <TaskFileUploader onUpload={handleUpload} processing={processing} serverErrors={serverErrors} />
                            </section>
                        )}

                        <section className="rounded-xl border border-[#BCCCDC] bg-white p-4 md:p-5">
                            <div className="mb-4 flex items-center justify-between border-b border-[#E3ECF6] pb-3">
                                <div className="flex items-center gap-2">
                                    <History className="size-4 text-[#7899B5]" aria-hidden="true" />
                                    <h2 className="text-[15px] font-semibold text-[#102A43]">Submission History</h2>
                                </div>
                                {latestVersion !== null && (
                                    <span className="rounded-full bg-[#E3ECF6] px-2.5 py-0.5 text-[11px] font-semibold text-[#102A43]">
                                        Latest: v{latestVersion}
                                    </span>
                                )}
                            </div>

                            {groupedVersions.length === 0 ? (
                                <p className="rounded-lg border border-dashed border-[#BCCCDC] bg-[#F7FAFC] px-4 py-8 text-center text-[13px] text-[#7899B5]">
                                    No submissions uploaded yet
                                </p>
                            ) : (
                                <div className="flex flex-col gap-4">
                                    {groupedVersions.map(([version, files]) => {
                                        const first = files[0];
                                        return (
                                            <article key={version} className="rounded-xl border border-[#E3ECF6] bg-[#F7FAFC] p-3.5 sm:p-4">
                                                <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                                                    <div className="flex items-center gap-2">
                                                        <span className="font-mono-code rounded-md bg-[#102A43] px-2 py-0.5 text-[11px] font-semibold text-white">
                                                            v{version}
                                                        </span>
                                                        {version === latestVersion && (
                                                            <span className="rounded-md bg-[#E2F2EB] px-2 py-0.5 text-[10px] font-semibold text-[#26634E] uppercase">
                                                                Latest
                                                            </span>
                                                        )}
                                                    </div>
                                                    <span className="text-[11px] text-[#486581]">
                                                        {first.uploader?.name ?? 'Unknown'} · {formatDate(first.created_at, true)}
                                                    </span>
                                                </div>

                                                <ul className="flex flex-col gap-2">
                                                    {files.map((file) => (
                                                        <li
                                                            key={file.public_id}
                                                            className="flex flex-col gap-2.5 rounded-lg border border-[#BCCCDC] bg-white px-3 py-2.5 sm:flex-row sm:items-center sm:justify-between"
                                                        >
                                                            <div className="flex min-w-0 items-center gap-2.5">
                                                                <FileText className="size-4 shrink-0 text-[#7899B5]" aria-hidden="true" />
                                                                <div className="min-w-0">
                                                                    <p className="truncate text-[13px] font-medium text-[#102A43]">
                                                                        {file.original_name}
                                                                    </p>
                                                                    <p className="text-[11px] text-[#7899B5]">{formatBytes(file.size_bytes)}</p>
                                                                </div>
                                                            </div>
                                                            <a
                                                                href={`/groups/${group.public_id}/submissions/${file.public_id}/download`}
                                                                className="inline-flex min-h-[40px] w-full shrink-0 items-center justify-center gap-1.5 rounded-lg border border-[#BCCCDC] bg-[#F7FAFC] px-3 text-[12px] font-medium text-[#102A43] transition-colors hover:bg-[#E3ECF6] sm:min-h-[34px] sm:w-auto"
                                                            >
                                                                <Download className="size-3.5 text-[#7899B5]" aria-hidden="true" />
                                                                <span>Download</span>
                                                            </a>
                                                        </li>
                                                    ))}
                                                </ul>
                                            </article>
                                        );
                                    })}
                                </div>
                            )}
                        </section>
                    </div>

                    {/* Right Column: Task Metadata */}
                    <aside className="flex flex-col gap-4 rounded-xl border border-[#BCCCDC] bg-white p-4 md:p-5 lg:col-span-4">
                        <h2 className="border-b border-[#E3ECF6] pb-3 text-[15px] font-semibold text-[#102A43]">Details</h2>

                        <dl className="flex flex-col gap-3.5 text-[13px]">
                            <div className="flex items-start justify-between gap-3">
                                <dt className="inline-flex items-center gap-1.5 text-[#486581]">
                                    <Calendar className="size-4 text-[#7899B5]" />
                                    <span>Deadline</span>
                                </dt>
                                <dd className="text-right font-medium text-[#102A43]">{formatDate(task.due_at)}</dd>
                            </div>

                            <div className="flex items-start justify-between gap-3">
                                <dt className="inline-flex items-center gap-1.5 text-[#486581]">
                                    <User className="size-4 text-[#7899B5]" />
                                    <span>Assignee</span>
                                </dt>
                                <dd className="text-right font-medium text-[#102A43]">{task.assignee?.name ?? 'Unassigned'}</dd>
                            </div>

                            <div className="flex items-start justify-between gap-3">
                                <dt className="inline-flex items-center gap-1.5 text-[#486581]">
                                    <User className="size-4 text-[#7899B5]" />
                                    <span>Reviewer</span>
                                </dt>
                                <dd className="text-right font-medium text-[#102A43]">{task.reviewer?.name ?? 'None assigned'}</dd>
                            </div>
                        </dl>
                    </aside>
                </div>
            </div>
        </AppLayout>
    );
}
