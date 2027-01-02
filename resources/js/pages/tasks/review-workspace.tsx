import { ResponsiveModal } from '@/components/responsive-modal';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { Head, router } from '@inertiajs/react';
import { CheckCircle2, Download, FileText, MessageSquare, RotateCcw, Send, XCircle } from 'lucide-react';
import { useMemo, useState } from 'react';

export interface ReviewSubmission {
    public_id: string;
    version: number;
    original_name: string;
    mime_type: string;
    size_bytes: number;
    created_at: string | null;
}

export interface ReviewFeedbackEntry {
    id: number;
    action_type: 'note' | 'approve' | 'request_changes' | 'reopen';
    body: string;
    author: { id: number; name: string; email: string } | null;
    created_at: string | null;
}

export interface ReviewTaskItem {
    public_id: string;
    title: string;
    description: string | null;
    priority: string;
    status: 'To Do' | 'In Progress' | 'For Review' | 'Completed' | string;
    due_at: string | null;
    assignee: { id: number; name: string; email: string } | null;
    reviewer: { id: number; name: string; email: string } | null;
    submissions: ReviewSubmission[];
    feedback: ReviewFeedbackEntry[];
}

export interface ReviewWorkspaceProps {
    group: {
        public_id: string;
        name: string;
    };
    viewerId: number;
    isLeader: boolean;
    tasks: ReviewTaskItem[];
    onFeedback?: (taskPublicId: string, payload: { action_type: 'note' | 'approve' | 'request_changes' | 'reopen'; body: string }) => void;
}

const ACTION_LABELS: Record<ReviewFeedbackEntry['action_type'], string> = {
    note: 'Review note',
    approve: 'Approved',
    request_changes: 'Changes requested',
    reopen: 'Reopened',
};

const ACTION_BADGE_STYLES: Record<ReviewFeedbackEntry['action_type'], string> = {
    note: 'border-[#BCCCDC] bg-[#F4F7FA] text-[#334E68]',
    approve: 'border-[#B8DEC9] bg-[#E2F2EB] text-[#26634E]',
    request_changes: 'border-[#E6CFA3] bg-[#FDF6E7] text-[#8A5A00]',
    reopen: 'border-[#D9B8B8] bg-[#FDF2F2] text-[#7A2020]',
};

const STATUS_STYLES: Record<string, string> = {
    'For Review': 'border-[#9FB3C8] bg-[#E3ECF6] text-[#102A43]',
    'In Progress': 'border-[#E6CFA3] bg-[#FDF6E7] text-[#8A5A00]',
    Completed: 'border-[#B8DEC9] bg-[#E2F2EB] text-[#26634E]',
    'To Do': 'border-[#D9E2EC] bg-[#F8FAFC] text-[#486581]',
};

function formatFileSize(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

export default function ReviewWorkspace({ group, viewerId, isLeader, tasks, onFeedback }: ReviewWorkspaceProps) {
    const visibleTasks = useMemo(() => tasks.filter((task) => (isLeader ? true : task.reviewer?.id === viewerId)), [isLeader, tasks, viewerId]);

    const [selectedTaskId, setSelectedTaskId] = useState<string | null>(visibleTasks[0]?.public_id ?? null);
    const [noteDraft, setNoteDraft] = useState('');
    const [reopenModalOpen, setReopenModalOpen] = useState(false);
    const [reopenReason, setReopenReason] = useState('');
    const [reopenError, setReopenError] = useState<string | null>(null);
    const [statusMessage, setStatusMessage] = useState<string | null>(null);

    const activeTask = visibleTasks.find((t) => t.public_id === selectedTaskId) ?? visibleTasks[0] ?? null;

    const dispatchFeedback = (task: ReviewTaskItem, action_type: ReviewFeedbackEntry['action_type'], body: string, successText: string) => {
        if (onFeedback) {
            onFeedback(task.public_id, { action_type, body });
            setStatusMessage(successText);
            return;
        }

        router.post(
            `/groups/${group.public_id}/tasks/${task.public_id}/feedback`,
            { action_type, body },
            {
                preserveScroll: true,
                onSuccess: () => setStatusMessage(successText),
            },
        );
    };

    const handlePostNote = (event: React.FormEvent) => {
        event.preventDefault();
        if (!activeTask) return;
        const trimmed = noteDraft.trim();
        if (!trimmed) return;
        dispatchFeedback(activeTask, 'note', trimmed, 'Feedback note posted.');
        setNoteDraft('');
    };

    const handleApprove = () => {
        if (!activeTask) return;
        dispatchFeedback(
            activeTask,
            'approve',
            noteDraft.trim() || 'Approved and marked Completed.',
            `Approved "${activeTask.title}" and marked Completed.`,
        );
        setNoteDraft('');
    };

    const handleRequestChanges = () => {
        if (!activeTask) return;
        const reason = noteDraft.trim() || 'Please revise and resubmit.';
        dispatchFeedback(activeTask, 'request_changes', reason, `Requested changes for "${activeTask.title}" (returned to In Progress).`);
        setNoteDraft('');
    };

    const handleConfirmReopen = (event: React.FormEvent) => {
        event.preventDefault();
        if (!activeTask) return;
        const trimmed = reopenReason.trim();
        if (!trimmed) {
            setReopenError('A written reason is required to reopen a task.');
            return;
        }
        setReopenError(null);
        dispatchFeedback(activeTask, 'reopen', trimmed, `Reopened "${activeTask.title}" and returned to In Progress.`);
        setReopenReason('');
        setReopenModalOpen(false);
    };

    return (
        <AppLayout
            breadcrumbs={[
                { title: group.name, href: `/groups/${group.public_id}` },
                {
                    title: 'Review Workspace',
                    href: `/groups/${group.public_id}/tasks`,
                },
            ]}
        >
            <Head title={`Review Workspace — ${group.name}`} />

            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-1 border-b border-[#BCCCDC] pb-4">
                    <h1 className="text-2xl font-semibold tracking-tight text-[#102A43]">Review Workspace</h1>
                    <p className="text-sm text-[#486581]">
                        {isLeader ? `Showing all reviewable tasks in ${group.name}.` : `Showing tasks assigned to you for review in ${group.name}.`}
                    </p>
                </header>

                {statusMessage && (
                    <div role="status" className="rounded-lg border border-[#B8DEC9] bg-[#E2F2EB] px-4 py-3 text-sm font-medium text-[#26634E]">
                        {statusMessage}
                    </div>
                )}

                {visibleTasks.length === 0 ? (
                    <div className="rounded-xl border border-[#BCCCDC] bg-white p-8 text-center">
                        <p className="text-base font-medium text-[#102A43]">No tasks waiting for your review</p>
                        <p className="mt-1 text-sm text-[#627D98]">When a teammate submits work assigned to you, it will appear here.</p>
                    </div>
                ) : (
                    <div className="grid gap-6 lg:grid-cols-[320px_1fr]">
                        {/* Queue list */}
                        <aside aria-label="Review queue" className="flex flex-col gap-2">
                            {visibleTasks.map((task) => {
                                const isActive = activeTask?.public_id === task.public_id;
                                return (
                                    <button
                                        key={task.public_id}
                                        type="button"
                                        onClick={() => {
                                            setSelectedTaskId(task.public_id);
                                            setStatusMessage(null);
                                        }}
                                        className={`flex min-h-[44px] w-full flex-col items-start gap-1 rounded-xl border p-4 text-left transition ${
                                            isActive ? 'border-[#102A43] bg-[#E3ECF6]/60' : 'border-[#BCCCDC] bg-white hover:border-[#7899B5]'
                                        }`}
                                    >
                                        <span className="text-sm font-semibold text-[#102A43]">{task.title}</span>
                                        <div className="flex flex-wrap items-center gap-2 text-xs text-[#627D98]">
                                            <span>Assignee: {task.assignee?.name ?? 'Unassigned'}</span>
                                            <span
                                                className={`rounded-full border px-2 py-0.5 font-medium ${STATUS_STYLES[task.status] ?? STATUS_STYLES['To Do']}`}
                                            >
                                                {task.status}
                                            </span>
                                        </div>
                                    </button>
                                );
                            })}
                        </aside>

                        {/* Active task review pane */}
                        {activeTask && (
                            <section className="flex flex-col gap-6 rounded-xl border border-[#BCCCDC] bg-white p-5 md:p-6">
                                <div className="flex flex-col gap-3 border-b border-[#D9E2EC] pb-4 sm:flex-row sm:items-start sm:justify-between">
                                    <div className="space-y-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h2 className="text-xl font-semibold text-[#102A43]">{activeTask.title}</h2>
                                            <span
                                                className={`rounded-full border px-2.5 py-0.5 text-xs font-medium ${STATUS_STYLES[activeTask.status] ?? STATUS_STYLES['To Do']}`}
                                            >
                                                {activeTask.status}
                                            </span>
                                        </div>
                                        <p className="text-sm text-[#486581]">
                                            Assignee: <span className="font-medium text-[#102A43]">{activeTask.assignee?.name ?? 'Unassigned'}</span>
                                            {activeTask.due_at && (
                                                <>
                                                    {' '}
                                                    · Due <span className="font-mono text-xs">{activeTask.due_at.slice(0, 10)}</span>
                                                </>
                                            )}
                                        </p>
                                    </div>

                                    <div className="flex flex-wrap gap-2">
                                        {activeTask.status !== 'Completed' && (
                                            <>
                                                <Button
                                                    type="button"
                                                    onClick={handleApprove}
                                                    className="min-h-[44px] bg-[#102A43] text-white hover:bg-[#243B53]"
                                                >
                                                    <CheckCircle2 className="mr-1.5 h-4 w-4" />
                                                    Approve
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    onClick={handleRequestChanges}
                                                    className="min-h-[44px] border-[#BCCCDC] text-[#102A43]"
                                                >
                                                    <XCircle className="mr-1.5 h-4 w-4" />
                                                    Request Changes
                                                </Button>
                                            </>
                                        )}
                                        {activeTask.status === 'Completed' && (
                                            <Button
                                                type="button"
                                                variant="outline"
                                                onClick={() => {
                                                    setReopenError(null);
                                                    setReopenModalOpen(true);
                                                }}
                                                className="min-h-[44px] border-[#D9B8B8] text-[#7A2020] hover:bg-[#FDF2F2]"
                                            >
                                                <RotateCcw className="mr-1.5 h-4 w-4" />
                                                Reopen Task
                                            </Button>
                                        )}
                                    </div>
                                </div>

                                {activeTask.description && <p className="text-sm leading-relaxed text-[#334E68]">{activeTask.description}</p>}

                                {/* Uploaded files */}
                                <div className="space-y-3">
                                    <h3 className="flex items-center gap-2 text-sm font-semibold text-[#102A43]">
                                        <FileText className="h-4 w-4 text-[#7899B5]" />
                                        Uploaded Files ({activeTask.submissions.length})
                                    </h3>
                                    {activeTask.submissions.length === 0 ? (
                                        <p className="rounded-lg border border-dashed border-[#BCCCDC] px-4 py-3 text-sm text-[#627D98]">
                                            No files uploaded yet.
                                        </p>
                                    ) : (
                                        <ul className="divide-y divide-[#D9E2EC] rounded-lg border border-[#BCCCDC]">
                                            {activeTask.submissions.map((file) => (
                                                <li
                                                    key={file.public_id}
                                                    className="flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-sm"
                                                >
                                                    <div className="flex items-center gap-2">
                                                        <span className="rounded border border-[#BCCCDC] bg-[#F4F7FA] px-1.5 py-0.5 font-mono text-xs text-[#102A43]">
                                                            v{file.version}
                                                        </span>
                                                        <span className="font-medium text-[#102A43]">{file.original_name}</span>
                                                        <span className="font-mono text-xs text-[#627D98]">{formatFileSize(file.size_bytes)}</span>
                                                    </div>
                                                    <a
                                                        href={`/groups/${group.public_id}/submissions/${file.public_id}/download`}
                                                        className="inline-flex min-h-[36px] items-center gap-1 rounded-md border border-[#BCCCDC] px-3 text-xs font-medium text-[#102A43] hover:bg-[#E3ECF6]"
                                                    >
                                                        <Download className="h-3.5 w-3.5" />
                                                        Download
                                                    </a>
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </div>

                                {/* Feedback timeline */}
                                <div className="space-y-3">
                                    <h3 className="flex items-center gap-2 text-sm font-semibold text-[#102A43]">
                                        <MessageSquare className="h-4 w-4 text-[#7899B5]" />
                                        Feedback Timeline
                                    </h3>
                                    {activeTask.feedback.length === 0 ? (
                                        <p className="rounded-lg border border-dashed border-[#BCCCDC] px-4 py-3 text-sm text-[#627D98]">
                                            No feedback entries yet.
                                        </p>
                                    ) : (
                                        <ol className="space-y-2">
                                            {activeTask.feedback.map((entry) => (
                                                <li key={entry.id} className="rounded-lg border border-[#D9E2EC] bg-[#F8FAFC] p-3 text-sm">
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <span className="font-semibold text-[#102A43]">{entry.author?.name ?? 'Reviewer'}</span>
                                                        <span
                                                            className={`rounded-full border px-2 py-0.5 text-xs font-medium ${ACTION_BADGE_STYLES[entry.action_type]}`}
                                                        >
                                                            {ACTION_LABELS[entry.action_type]}
                                                        </span>
                                                    </div>
                                                    <p className="mt-1 text-[#334E68]">{entry.body}</p>
                                                </li>
                                            ))}
                                        </ol>
                                    )}

                                    <form onSubmit={handlePostNote} className="flex flex-col gap-2 pt-2">
                                        <Label htmlFor="review-note-input" className="text-xs font-medium text-[#486581]">
                                            Add review note
                                        </Label>
                                        <div className="flex flex-col gap-2 sm:flex-row">
                                            <textarea
                                                id="review-note-input"
                                                value={noteDraft}
                                                onChange={(e) => setNoteDraft(e.target.value)}
                                                placeholder="Write feedback or notes for the assignee..."
                                                rows={2}
                                                className="flex-1 rounded-lg border border-[#BCCCDC] bg-white px-3 py-2 text-sm text-[#102A43] focus:border-[#102A43] focus:outline-none"
                                            />
                                            <Button type="submit" variant="outline" className="min-h-[44px] border-[#BCCCDC] text-[#102A43]">
                                                <Send className="mr-1.5 h-4 w-4" />
                                                Post Note
                                            </Button>
                                        </div>
                                    </form>
                                </div>
                            </section>
                        )}
                    </div>
                )}
            </div>

            <ResponsiveModal
                open={reopenModalOpen}
                onOpenChange={(open) => {
                    setReopenModalOpen(open);
                    if (!open) setReopenError(null);
                }}
                title="Reopen Completed Task"
                description="Provide a clear written reason before returning this task to In Progress."
            >
                <form onSubmit={handleConfirmReopen} className="flex flex-col gap-4">
                    <div className="space-y-2">
                        <Label htmlFor="reopen-reason-textarea">Written reason (required)</Label>
                        <textarea
                            id="reopen-reason-textarea"
                            value={reopenReason}
                            onChange={(e) => {
                                setReopenReason(e.target.value);
                                if (reopenError) setReopenError(null);
                            }}
                            rows={3}
                            placeholder="Explain what still needs revision..."
                            className="w-full rounded-lg border border-[#BCCCDC] bg-white px-3 py-2 text-sm text-[#102A43] focus:border-[#102A43] focus:outline-none"
                        />
                        {reopenError && (
                            <p role="alert" className="text-xs font-medium text-[#7A2020]">
                                {reopenError}
                            </p>
                        )}
                    </div>
                    <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <Button type="button" variant="outline" onClick={() => setReopenModalOpen(false)} className="min-h-[44px]">
                            Cancel
                        </Button>
                        <Button type="submit" className="min-h-[44px] bg-[#7A2020] text-white hover:bg-[#5E1717]">
                            Confirm Reopen
                        </Button>
                    </div>
                </form>
            </ResponsiveModal>
        </AppLayout>
    );
}
