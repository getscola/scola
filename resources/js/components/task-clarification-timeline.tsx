import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { router } from '@inertiajs/react';
import { MessageCircleQuestion, Reply, Send } from 'lucide-react';
import { useMemo, useState } from 'react';

export interface ClarificationItem {
    id: number;
    question: string;
    requester: { id: number; name: string; email: string } | null;
    answer: string | null;
    answered_by: { id: number; name: string; email: string } | null;
    answered_at: string | null;
    created_at: string | null;
}

export interface TaskClarificationTimelineProps {
    groupPublicId: string;
    taskPublicId: string;
    canAsk: boolean;
    canAnswer: boolean;
    clarifications: ClarificationItem[];
    onAskQuestion?: (question: string) => void;
    onAnswerQuestion?: (clarificationId: number, answer: string) => void;
}

function formatTimestamp(iso: string | null): string {
    if (!iso) return '';
    return iso.replace('T', ' ').slice(0, 16);
}

export function TaskClarificationTimeline({
    groupPublicId,
    taskPublicId,
    canAsk,
    canAnswer,
    clarifications,
    onAskQuestion,
    onAnswerQuestion,
}: TaskClarificationTimelineProps) {
    const [questionDraft, setQuestionDraft] = useState('');
    const [questionError, setQuestionError] = useState<string | null>(null);
    const [replyDrafts, setReplyDrafts] = useState<Record<number, string>>({});
    const [replyErrors, setReplyErrors] = useState<Record<number, string>>({});
    const [statusMessage, setStatusMessage] = useState<string | null>(null);

    const chronological = useMemo(
        () =>
            [...clarifications].sort((a, b) => {
                const aTime = a.created_at ?? '';
                const bTime = b.created_at ?? '';
                if (aTime !== bTime) return aTime.localeCompare(bTime);
                return a.id - b.id;
            }),
        [clarifications],
    );

    const handleAskSubmit = (event: React.FormEvent) => {
        event.preventDefault();
        const trimmed = questionDraft.trim();
        if (!trimmed) {
            setQuestionError('Please enter a clarification question.');
            return;
        }
        setQuestionError(null);

        if (onAskQuestion) {
            onAskQuestion(trimmed);
            setQuestionDraft('');
            setStatusMessage('Clarification question posted.');
            return;
        }

        router.post(
            `/groups/${groupPublicId}/tasks/${taskPublicId}/clarifications`,
            { question: trimmed },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setQuestionDraft('');
                    setStatusMessage('Clarification question posted.');
                },
            },
        );
    };

    const handleReplySubmit = (event: React.FormEvent, clarificationId: number) => {
        event.preventDefault();
        const trimmed = (replyDrafts[clarificationId] ?? '').trim();
        if (!trimmed) {
            setReplyErrors((prev) => ({
                ...prev,
                [clarificationId]: 'Please enter a reply before posting.',
            }));
            return;
        }
        setReplyErrors((prev) => {
            const next = { ...prev };
            delete next[clarificationId];
            return next;
        });

        if (onAnswerQuestion) {
            onAnswerQuestion(clarificationId, trimmed);
            setReplyDrafts((prev) => ({ ...prev, [clarificationId]: '' }));
            setStatusMessage('Clarification answer posted.');
            return;
        }

        router.post(
            `/groups/${groupPublicId}/clarifications/${clarificationId}/answer`,
            { answer: trimmed },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setReplyDrafts((prev) => ({
                        ...prev,
                        [clarificationId]: '',
                    }));
                    setStatusMessage('Clarification answer posted.');
                },
            },
        );
    };

    return (
        <section aria-label="Task clarifications" className="flex flex-col gap-5 rounded-xl border border-[#BCCCDC] bg-white p-5">
            <header className="flex items-center gap-2 border-b border-[#D9E2EC] pb-3">
                <MessageCircleQuestion className="h-4 w-4 text-[#7899B5]" />
                <h2 className="text-base font-semibold text-[#102A43]">Task Clarifications ({chronological.length})</h2>
            </header>

            {statusMessage && (
                <div role="status" className="rounded-lg border border-[#B8DEC9] bg-[#E2F2EB] px-4 py-2.5 text-sm font-medium text-[#26634E]">
                    {statusMessage}
                </div>
            )}

            {chronological.length === 0 ? (
                <p className="rounded-lg border border-dashed border-[#BCCCDC] px-4 py-3 text-sm text-[#627D98]">No clarification questions yet.</p>
            ) : (
                <ol className="space-y-4">
                    {chronological.map((item) => (
                        <li key={item.id} className="space-y-3 rounded-lg border border-[#D9E2EC] bg-[#F8FAFC] p-4">
                            {/* Question */}
                            <div className="space-y-1 text-sm">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <span className="font-semibold text-[#102A43]">{item.requester?.name ?? 'Member'}</span>
                                    {item.created_at && <span className="font-mono text-xs text-[#627D98]">{formatTimestamp(item.created_at)}</span>}
                                </div>
                                <p className="text-[#334E68]">{item.question}</p>
                            </div>

                            {/* Leader reply */}
                            {item.answer ? (
                                <div className="space-y-1 rounded-lg border border-[#BCCCDC] bg-white p-3 text-sm">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <span className="inline-flex items-center gap-1.5 font-semibold text-[#102A43]">
                                            <Reply className="h-3.5 w-3.5 text-[#7899B5]" />
                                            {item.answered_by?.name ?? 'Group Leader'}
                                        </span>
                                        {item.answered_at && (
                                            <span className="font-mono text-xs text-[#627D98]">{formatTimestamp(item.answered_at)}</span>
                                        )}
                                    </div>
                                    <p className="text-[#334E68]">{item.answer}</p>
                                </div>
                            ) : canAnswer ? (
                                <form onSubmit={(e) => handleReplySubmit(e, item.id)} className="flex flex-col gap-2 border-t border-[#D9E2EC] pt-3">
                                    <Label htmlFor={`clarification-reply-${item.id}`} className="text-xs font-medium text-[#486581]">
                                        Group Leader reply
                                    </Label>
                                    <div className="flex flex-col gap-2 sm:flex-row">
                                        <textarea
                                            id={`clarification-reply-${item.id}`}
                                            value={replyDrafts[item.id] ?? ''}
                                            onChange={(e) => {
                                                setReplyDrafts((prev) => ({
                                                    ...prev,
                                                    [item.id]: e.target.value,
                                                }));
                                                if (replyErrors[item.id]) {
                                                    setReplyErrors((prev) => {
                                                        const next = {
                                                            ...prev,
                                                        };
                                                        delete next[item.id];
                                                        return next;
                                                    });
                                                }
                                            }}
                                            rows={2}
                                            placeholder="Write a clear answer..."
                                            className="flex-1 rounded-lg border border-[#BCCCDC] bg-white px-3 py-2 text-sm text-[#102A43] focus:border-[#102A43] focus:outline-none"
                                        />
                                        <Button type="submit" className="min-h-[44px] bg-[#102A43] text-white hover:bg-[#243B53]">
                                            Post Reply
                                        </Button>
                                    </div>
                                    {replyErrors[item.id] && (
                                        <p role="alert" className="text-xs font-medium text-[#7A2020]">
                                            {replyErrors[item.id]}
                                        </p>
                                    )}
                                </form>
                            ) : (
                                <p className="text-xs text-[#627D98] italic">Awaiting reply from Group Leader.</p>
                            )}
                        </li>
                    ))}
                </ol>
            )}

            {canAsk && (
                <form onSubmit={handleAskSubmit} className="flex flex-col gap-2 border-t border-[#D9E2EC] pt-4">
                    <Label htmlFor="clarification-question-input" className="text-sm font-semibold text-[#102A43]">
                        Ask a clarification question
                    </Label>
                    <div className="flex flex-col gap-2 sm:flex-row">
                        <textarea
                            id="clarification-question-input"
                            value={questionDraft}
                            onChange={(e) => {
                                setQuestionDraft(e.target.value);
                                if (questionError) setQuestionError(null);
                            }}
                            rows={2}
                            placeholder="Ask about scope, format, or requirements..."
                            className="flex-1 rounded-lg border border-[#BCCCDC] bg-white px-3 py-2 text-sm text-[#102A43] focus:border-[#102A43] focus:outline-none"
                        />
                        <Button type="submit" className="min-h-[44px] bg-[#102A43] text-white hover:bg-[#243B53]">
                            <Send className="mr-1.5 h-4 w-4" />
                            Post Question
                        </Button>
                    </div>
                    {questionError && (
                        <p role="alert" className="text-xs font-medium text-[#7A2020]">
                            {questionError}
                        </p>
                    )}
                </form>
            )}
        </section>
    );
}
