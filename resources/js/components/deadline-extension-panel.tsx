import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { router } from '@inertiajs/react';
import { CalendarClock, Check, X } from 'lucide-react';
import { useState } from 'react';

export interface ExtensionRequestItem {
    id: number;
    proposed_due_at: string | null;
    reason: string;
    status: 'pending' | 'approved' | 'rejected' | string;
    requester: { id: number; name: string; email: string } | null;
    decider: { id: number; name: string; email: string } | null;
    decided_at: string | null;
    created_at: string | null;
}

export interface DeadlineExtensionPanelProps {
    groupPublicId: string;
    taskPublicId: string;
    currentDueAt: string | null;
    canRequest: boolean;
    canDecide: boolean;
    requests: ExtensionRequestItem[];
    onSubmitRequest?: (payload: { proposed_due_at: string; reason: string }) => void;
    onDecideRequest?: (extensionId: number, status: 'approved' | 'rejected') => void;
}

const STATUS_BADGE_STYLES: Record<string, string> = {
    pending: 'border-[#E6CFA3] bg-[#FDF6E7] text-[#8A5A00]',
    approved: 'border-[#B8DEC9] bg-[#E2F2EB] text-[#26634E]',
    rejected: 'border-[#D9B8B8] bg-[#FDF2F2] text-[#7A2020]',
};

export function DeadlineExtensionPanel({
    groupPublicId,
    taskPublicId,
    currentDueAt,
    canRequest,
    canDecide,
    requests,
    onSubmitRequest,
    onDecideRequest,
}: DeadlineExtensionPanelProps) {
    const [proposedDate, setProposedDate] = useState('');
    const [reason, setReason] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [feedback, setFeedback] = useState<string | null>(null);

    const handleSubmit = (event: React.FormEvent) => {
        event.preventDefault();
        const trimmedReason = reason.trim();

        if (!proposedDate) {
            setError('Please select a proposed due date.');
            return;
        }
        if (!trimmedReason) {
            setError('A written reason is required for extension requests.');
            return;
        }

        setError(null);
        const payload = {
            proposed_due_at: proposedDate,
            reason: trimmedReason,
        };

        if (onSubmitRequest) {
            onSubmitRequest(payload);
            setProposedDate('');
            setReason('');
            setFeedback('Deadline extension request submitted.');
            return;
        }

        router.post(`/groups/${groupPublicId}/tasks/${taskPublicId}/extensions`, payload, {
            preserveScroll: true,
            onSuccess: () => {
                setProposedDate('');
                setReason('');
                setFeedback('Deadline extension request submitted.');
            },
        });
    };

    const handleDecision = (extensionId: number, status: 'approved' | 'rejected') => {
        const message = status === 'approved' ? 'Deadline extension request approved.' : 'Deadline extension request rejected.';

        if (onDecideRequest) {
            onDecideRequest(extensionId, status);
            setFeedback(message);
            return;
        }

        router.post(
            `/groups/${groupPublicId}/extensions/${extensionId}/decide`,
            { status },
            {
                preserveScroll: true,
                onSuccess: () => setFeedback(message),
            },
        );
    };

    return (
        <section aria-label="Deadline extension requests" className="flex flex-col gap-5 rounded-xl border border-[#BCCCDC] bg-white p-5">
            <header className="flex flex-wrap items-center justify-between gap-2 border-b border-[#D9E2EC] pb-3">
                <div className="flex items-center gap-2">
                    <CalendarClock className="h-4 w-4 text-[#7899B5]" />
                    <h2 className="text-base font-semibold text-[#102A43]">Deadline Extensions</h2>
                </div>
                {currentDueAt && <span className="font-mono text-xs text-[#627D98]">Current due: {currentDueAt.slice(0, 10)}</span>}
            </header>

            {feedback && (
                <div role="status" className="rounded-lg border border-[#B8DEC9] bg-[#E2F2EB] px-4 py-2.5 text-sm font-medium text-[#26634E]">
                    {feedback}
                </div>
            )}

            {canRequest && (
                <form onSubmit={handleSubmit} className="flex flex-col gap-3 rounded-lg border border-[#D9E2EC] bg-[#F8FAFC] p-4">
                    <h3 className="text-sm font-semibold text-[#102A43]">Request an extension</h3>

                    <div className="grid gap-3 sm:grid-cols-[200px_1fr]">
                        <div className="space-y-1.5">
                            <Label htmlFor="extension-proposed-date">Proposed due date</Label>
                            <Input
                                id="extension-proposed-date"
                                type="date"
                                value={proposedDate}
                                onChange={(e) => {
                                    setProposedDate(e.target.value);
                                    if (error) setError(null);
                                }}
                                className="min-h-[44px] border-[#BCCCDC] bg-white"
                            />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="extension-reason">Reason (required)</Label>
                            <textarea
                                id="extension-reason"
                                value={reason}
                                onChange={(e) => {
                                    setReason(e.target.value);
                                    if (error) setError(null);
                                }}
                                rows={2}
                                placeholder="Explain why you need more time..."
                                className="w-full rounded-lg border border-[#BCCCDC] bg-white px-3 py-2 text-sm text-[#102A43] focus:border-[#102A43] focus:outline-none"
                            />
                        </div>
                    </div>

                    {error && (
                        <p role="alert" className="text-xs font-medium text-[#7A2020]">
                            {error}
                        </p>
                    )}

                    <div className="flex justify-end">
                        <Button type="submit" className="min-h-[44px] bg-[#102A43] text-white hover:bg-[#243B53]">
                            Submit Request
                        </Button>
                    </div>
                </form>
            )}

            <div className="space-y-3">
                <h3 className="text-sm font-semibold text-[#102A43]">Request History ({requests.length})</h3>

                {requests.length === 0 ? (
                    <p className="rounded-lg border border-dashed border-[#BCCCDC] px-4 py-3 text-sm text-[#627D98]">
                        No deadline extension requests yet.
                    </p>
                ) : (
                    <ul className="space-y-2.5">
                        {requests.map((item) => (
                            <li
                                key={item.id}
                                className="flex flex-col gap-3 rounded-lg border border-[#D9E2EC] bg-white p-4 sm:flex-row sm:items-start sm:justify-between"
                            >
                                <div className="space-y-1 text-sm">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="font-semibold text-[#102A43]">{item.requester?.name ?? 'Member'}</span>
                                        <span
                                            className={`rounded-full border px-2 py-0.5 text-xs font-medium capitalize ${
                                                STATUS_BADGE_STYLES[item.status] ?? STATUS_BADGE_STYLES.pending
                                            }`}
                                        >
                                            {item.status}
                                        </span>
                                        {item.proposed_due_at && (
                                            <span className="font-mono text-xs text-[#486581]">Proposed: {item.proposed_due_at.slice(0, 10)}</span>
                                        )}
                                    </div>
                                    <p className="text-[#334E68]">{item.reason}</p>
                                    {item.decider && <p className="text-xs text-[#627D98]">Decided by {item.decider.name}</p>}
                                </div>

                                {canDecide && item.status === 'pending' && (
                                    <div className="flex flex-wrap gap-2">
                                        <Button
                                            type="button"
                                            onClick={() => handleDecision(item.id, 'approved')}
                                            className="min-h-[44px] bg-[#102A43] text-white hover:bg-[#243B53]"
                                        >
                                            <Check className="mr-1.5 h-4 w-4" />
                                            Approve
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() => handleDecision(item.id, 'rejected')}
                                            className="min-h-[44px] border-[#D9B8B8] text-[#7A2020] hover:bg-[#FDF2F2]"
                                        >
                                            <X className="mr-1.5 h-4 w-4" />
                                            Reject
                                        </Button>
                                    </div>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </section>
    );
}
