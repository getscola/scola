import { ResponsiveModal } from '@/components/responsive-modal';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { Head, router } from '@inertiajs/react';
import { CheckCircle2, Lock, Plus, Trash2, Vote, XCircle } from 'lucide-react';
import { useState } from 'react';

export interface PollOptionItem {
    id: number;
    label: string;
    votes_count?: number;
}

export interface PollItem {
    id: number;
    question: string;
    rule: 'majority' | 'unanimous' | string;
    status: 'open' | 'closed' | 'cancelled' | string;
    closes_at: string | null;
    closed_at: string | null;
    created_at: string | null;
    creator: { id: number; name: string } | null;
    can_manage: boolean;
    has_voted: boolean;
    options: PollOptionItem[];
    total_votes?: number;
    outcome?: 'passed' | 'failed' | 'tie' | string;
    winning_option_id?: number | null;
}

export interface PollsIndexProps {
    group: {
        public_id: string;
        name: string;
        leader_user_id: number;
    };
    polls: PollItem[];
    onCreatePoll?: (payload: { question: string; rule: 'majority' | 'unanimous'; options: string[]; closes_at: string }) => void;
    onVote?: (pollId: number, optionId: number) => void;
    onClosePoll?: (pollId: number) => void;
    onCancelPoll?: (pollId: number) => void;
}

const STATUS_STYLES: Record<string, string> = {
    open: 'border-[#B8DEC9] bg-[#E2F2EB] text-[#26634E]',
    closed: 'border-[#9FB3C8] bg-[#E3ECF6] text-[#102A43]',
    cancelled: 'border-[#D9B8B8] bg-[#FDF2F2] text-[#7A2020]',
};

const OUTCOME_STYLES: Record<string, string> = {
    passed: 'border-[#B8DEC9] bg-[#E2F2EB] text-[#26634E]',
    tie: 'border-[#E6CFA3] bg-[#FDF6E7] text-[#8A5A00]',
    failed: 'border-[#D9B8B8] bg-[#FDF2F2] text-[#7A2020]',
};

export default function PollsIndex({ group, polls, onCreatePoll, onVote, onClosePoll, onCancelPoll }: PollsIndexProps) {
    const [createOpen, setCreateOpen] = useState(false);
    const [question, setQuestion] = useState('');
    const [rule, setRule] = useState<'majority' | 'unanimous'>('majority');
    const [closesAt, setClosesAt] = useState('');
    const [choices, setChoices] = useState<string[]>(['', '']);
    const [formError, setFormError] = useState<string | null>(null);
    const [selectedByPoll, setSelectedByPoll] = useState<Record<number, number>>({});
    const [statusMessage, setStatusMessage] = useState<string | null>(null);

    const handleChoiceChange = (index: number, value: string) => {
        setChoices((prev) => prev.map((item, idx) => (idx === index ? value : item)));
    };

    const handleAddChoice = () => {
        setChoices((prev) => [...prev, '']);
    };

    const handleRemoveChoice = (index: number) => {
        if (choices.length <= 2) return;
        setChoices((prev) => prev.filter((_, idx) => idx !== index));
    };

    const handleCreateSubmit = (event: React.FormEvent) => {
        event.preventDefault();
        const trimmedQuestion = question.trim();
        const cleanedOptions = choices.map((c) => c.trim()).filter(Boolean);

        if (!trimmedQuestion) {
            setFormError('Please enter a poll question.');
            return;
        }
        if (cleanedOptions.length < 2) {
            setFormError('Please provide at least 2 answer choices.');
            return;
        }
        if (!closesAt) {
            setFormError('Please select a closing date and time.');
            return;
        }

        setFormError(null);
        const payload = {
            question: trimmedQuestion,
            rule,
            options: cleanedOptions,
            closes_at: closesAt,
        };

        if (onCreatePoll) {
            onCreatePoll(payload);
            setQuestion('');
            setChoices(['', '']);
            setClosesAt('');
            setCreateOpen(false);
            setStatusMessage('Poll created.');
            return;
        }

        router.post(`/groups/${group.public_id}/polls`, payload, {
            preserveScroll: true,
            onSuccess: () => {
                setQuestion('');
                setChoices(['', '']);
                setClosesAt('');
                setCreateOpen(false);
                setStatusMessage('Poll created.');
            },
        });
    };

    const handleVoteSubmit = (pollId: number) => {
        const optionId = selectedByPoll[pollId];
        if (!optionId) return;

        if (onVote) {
            onVote(pollId, optionId);
            setStatusMessage('Vote recorded.');
            return;
        }

        router.post(
            `/groups/${group.public_id}/polls/${pollId}/vote`,
            { poll_option_id: optionId },
            {
                preserveScroll: true,
                onSuccess: () => setStatusMessage('Vote recorded.'),
            },
        );
    };

    const handleClosePoll = (pollId: number) => {
        if (onClosePoll) {
            onClosePoll(pollId);
            setStatusMessage('Poll closed.');
            return;
        }
        router.post(`/groups/${group.public_id}/polls/${pollId}/close`, {}, { preserveScroll: true });
    };

    const handleCancelPoll = (pollId: number) => {
        if (onCancelPoll) {
            onCancelPoll(pollId);
            setStatusMessage('Poll cancelled.');
            return;
        }
        router.post(`/groups/${group.public_id}/polls/${pollId}/cancel`, {}, { preserveScroll: true });
    };

    return (
        <AppLayout
            breadcrumbs={[
                { title: group.name, href: `/groups/${group.public_id}` },
                { title: 'Polls', href: `/groups/${group.public_id}/polls` },
            ]}
        >
            <Head title={`Polls — ${group.name}`} />

            <div className="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-3 border-b border-[#BCCCDC] pb-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight text-[#102A43]">Group Polls</h1>
                        <p className="text-sm text-[#486581]">Secret-ballot polls for {group.name}. Results appear after voting closes.</p>
                    </div>
                    <Button type="button" onClick={() => setCreateOpen(true)} className="min-h-[44px] bg-[#102A43] text-white hover:bg-[#243B53]">
                        <Plus className="mr-1.5 h-4 w-4" />
                        Create Poll
                    </Button>
                </header>

                {statusMessage && (
                    <div role="status" className="rounded-lg border border-[#B8DEC9] bg-[#E2F2EB] px-4 py-3 text-sm font-medium text-[#26634E]">
                        {statusMessage}
                    </div>
                )}

                {polls.length === 0 ? (
                    <div className="rounded-xl border border-dashed border-[#BCCCDC] bg-white p-10 text-center">
                        <Vote className="mx-auto h-6 w-6 text-[#7899B5]" />
                        <p className="mt-2 text-base font-medium text-[#102A43]">No polls yet</p>
                        <p className="mt-1 text-sm text-[#627D98]">Create a poll to gather secret votes from your group.</p>
                    </div>
                ) : (
                    <ul className="space-y-4">
                        {polls.map((poll) => {
                            const isOpen = poll.status === 'open';
                            const isClosed = poll.status === 'closed';
                            return (
                                <li key={poll.id} className="space-y-4 rounded-xl border border-[#BCCCDC] bg-white p-5">
                                    <div className="flex flex-col gap-3 border-b border-[#D9E2EC] pb-3 sm:flex-row sm:items-start sm:justify-between">
                                        <div className="space-y-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <h2 className="text-lg font-semibold text-[#102A43]">{poll.question}</h2>
                                                <span
                                                    className={`rounded-full border px-2.5 py-0.5 text-xs font-medium capitalize ${
                                                        STATUS_STYLES[poll.status] ?? STATUS_STYLES.open
                                                    }`}
                                                >
                                                    {poll.status}
                                                </span>
                                                <span className="rounded-full border border-[#D9E2EC] bg-[#F8FAFC] px-2.5 py-0.5 text-xs font-medium text-[#486581] capitalize">
                                                    {poll.rule}
                                                </span>
                                                {isClosed && poll.outcome && (
                                                    <span
                                                        className={`rounded-full border px-2.5 py-0.5 text-xs font-semibold capitalize ${
                                                            OUTCOME_STYLES[poll.outcome] ?? OUTCOME_STYLES.tie
                                                        }`}
                                                    >
                                                        Outcome: {poll.outcome}
                                                    </span>
                                                )}
                                            </div>
                                            <p className="text-xs text-[#627D98]">
                                                {poll.creator ? `Created by ${poll.creator.name}` : 'Group poll'}
                                                {poll.closes_at && ` · Closes ${poll.closes_at.replace('T', ' ').slice(0, 16)}`}
                                            </p>
                                        </div>

                                        {isOpen && poll.can_manage && (
                                            <div className="flex flex-wrap gap-2">
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    onClick={() => handleClosePoll(poll.id)}
                                                    className="min-h-[40px] border-[#BCCCDC] text-[#102A43]"
                                                >
                                                    <CheckCircle2 className="mr-1.5 h-4 w-4" />
                                                    Close Poll
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    onClick={() => handleCancelPoll(poll.id)}
                                                    className="min-h-[40px] border-[#D9B8B8] text-[#7A2020] hover:bg-[#FDF2F2]"
                                                >
                                                    <XCircle className="mr-1.5 h-4 w-4" />
                                                    Cancel Poll
                                                </Button>
                                            </div>
                                        )}
                                    </div>

                                    {isOpen && (
                                        <div className="flex items-center gap-2 rounded-lg border border-[#D9E2EC] bg-[#F8FAFC] px-3 py-2 text-xs text-[#486581]">
                                            <Lock className="h-3.5 w-3.5 text-[#7899B5]" />
                                            <span>Live vote counts are hidden while this poll is open.</span>
                                        </div>
                                    )}

                                    <div className="space-y-2">
                                        {poll.options.map((option) => {
                                            const isWinner = isClosed && poll.winning_option_id === option.id;
                                            const count = option.votes_count ?? 0;
                                            const total = poll.total_votes ?? 0;
                                            const pct = total > 0 ? Math.round((count / total) * 100) : 0;

                                            if (isClosed) {
                                                return (
                                                    <div
                                                        key={option.id}
                                                        className={`space-y-1.5 rounded-lg border p-3 ${
                                                            isWinner ? 'border-[#B8DEC9] bg-[#F0F9F4]' : 'border-[#D9E2EC] bg-white'
                                                        }`}
                                                    >
                                                        <div className="flex items-center justify-between gap-2 text-sm">
                                                            <span className="font-medium text-[#102A43]">
                                                                {option.label}
                                                                {isWinner && (
                                                                    <span className="ml-2 rounded-full bg-[#102A43] px-2 py-0.5 text-[10px] font-semibold text-white">
                                                                        Winner
                                                                    </span>
                                                                )}
                                                            </span>
                                                            <span className="font-mono text-xs text-[#334E68]">
                                                                {count} {count === 1 ? 'vote' : 'votes'} ({pct}%)
                                                            </span>
                                                        </div>
                                                        <div className="h-2 w-full overflow-hidden rounded-full bg-[#E3ECF6]">
                                                            <div
                                                                className={`h-full rounded-full ${isWinner ? 'bg-[#26634E]' : 'bg-[#7899B5]'}`}
                                                                style={{ width: `${pct}%` }}
                                                            />
                                                        </div>
                                                    </div>
                                                );
                                            }

                                            return (
                                                <label
                                                    key={option.id}
                                                    className={`flex min-h-[44px] cursor-pointer items-center gap-3 rounded-lg border px-4 py-2.5 text-sm ${
                                                        selectedByPoll[poll.id] === option.id
                                                            ? 'border-[#102A43] bg-[#E3ECF6]/50'
                                                            : 'border-[#D9E2EC] bg-white hover:border-[#7899B5]'
                                                    }`}
                                                >
                                                    <input
                                                        type="radio"
                                                        name={`poll-${poll.id}`}
                                                        value={option.id}
                                                        disabled={!isOpen || poll.has_voted}
                                                        checked={selectedByPoll[poll.id] === option.id}
                                                        onChange={() =>
                                                            setSelectedByPoll((prev) => ({
                                                                ...prev,
                                                                [poll.id]: option.id,
                                                            }))
                                                        }
                                                    />
                                                    <span className="font-medium text-[#102A43]">{option.label}</span>
                                                </label>
                                            );
                                        })}
                                    </div>

                                    {isOpen && (
                                        <div className="flex justify-end">
                                            {poll.has_voted ? (
                                                <span className="rounded-lg border border-[#B8DEC9] bg-[#E2F2EB] px-3 py-2 text-xs font-semibold text-[#26634E]">
                                                    Your vote has been recorded
                                                </span>
                                            ) : (
                                                <Button
                                                    type="button"
                                                    disabled={!selectedByPoll[poll.id]}
                                                    onClick={() => handleVoteSubmit(poll.id)}
                                                    className="min-h-[44px] bg-[#102A43] text-white hover:bg-[#243B53]"
                                                >
                                                    Submit Secret Vote
                                                </Button>
                                            )}
                                        </div>
                                    )}
                                </li>
                            );
                        })}
                    </ul>
                )}
            </div>

            <ResponsiveModal
                open={createOpen}
                onOpenChange={(open) => {
                    setCreateOpen(open);
                    if (!open) setFormError(null);
                }}
                title="Create Group Poll"
                description="Live vote counts remain hidden until the poll closes."
            >
                <form onSubmit={handleCreateSubmit} className="flex flex-col gap-4">
                    <div className="space-y-1.5">
                        <Label htmlFor="poll-question">Question</Label>
                        <Input
                            id="poll-question"
                            value={question}
                            onChange={(e) => setQuestion(e.target.value)}
                            placeholder="e.g., When should we hold our mock defense?"
                            className="min-h-[44px] border-[#BCCCDC]"
                        />
                    </div>

                    <div className="grid gap-3 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label htmlFor="poll-rule">Decision Rule</Label>
                            <select
                                id="poll-rule"
                                value={rule}
                                onChange={(e) => setRule(e.target.value as 'majority' | 'unanimous')}
                                className="min-h-[44px] w-full rounded-lg border border-[#BCCCDC] bg-white px-3 text-sm text-[#102A43]"
                            >
                                <option value="majority">Majority</option>
                                <option value="unanimous">Unanimous</option>
                            </select>
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="poll-closes-at">Closes At</Label>
                            <Input
                                id="poll-closes-at"
                                type="datetime-local"
                                value={closesAt}
                                onChange={(e) => setClosesAt(e.target.value)}
                                className="min-h-[44px] border-[#BCCCDC]"
                            />
                        </div>
                    </div>

                    <div className="space-y-2">
                        <div className="flex items-center justify-between">
                            <Label>Choices (at least 2)</Label>
                            <Button type="button" variant="outline" size="sm" onClick={handleAddChoice}>
                                + Add Choice
                            </Button>
                        </div>
                        {choices.map((choice, idx) => (
                            <div key={idx} className="flex items-center gap-2">
                                <Input
                                    aria-label={`Choice ${idx + 1}`}
                                    value={choice}
                                    onChange={(e) => handleChoiceChange(idx, e.target.value)}
                                    placeholder={`Option ${idx + 1}`}
                                    className="min-h-[42px] border-[#BCCCDC]"
                                />
                                {choices.length > 2 && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => handleRemoveChoice(idx)}
                                        aria-label={`Remove choice ${idx + 1}`}
                                        className="min-h-[42px] border-[#D9B8B8] text-[#7A2020]"
                                    >
                                        <Trash2 className="h-4 w-4" />
                                    </Button>
                                )}
                            </div>
                        ))}
                    </div>

                    {formError && (
                        <p role="alert" className="text-xs font-medium text-[#7A2020]">
                            {formError}
                        </p>
                    )}

                    <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <Button type="button" variant="outline" onClick={() => setCreateOpen(false)} className="min-h-[44px]">
                            Cancel
                        </Button>
                        <Button type="submit" className="min-h-[44px] bg-[#102A43] text-white hover:bg-[#243B53]">
                            Publish Poll
                        </Button>
                    </div>
                </form>
            </ResponsiveModal>
        </AppLayout>
    );
}
