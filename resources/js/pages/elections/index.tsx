import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { Head, router } from '@inertiajs/react';
import { CheckCircle2, Crown, Lock, Plus, UserCheck, UserPlus, Vote, XCircle } from 'lucide-react';
import { useState } from 'react';

export interface ElectionMember {
    id: number;
    name: string;
    email: string;
}

export interface ElectionCandidate {
    id: number;
    user_id: number;
    name: string | null;
    email: string | null;
    consented: boolean;
    vote_count?: number;
}

export interface ElectionItem {
    id: number;
    status: string;
    closes_at: string | null;
    closed_at: string | null;
    created_at: string | null;
    updated_at: string | null;
    created_by: ElectionMember | null;
    has_voted: boolean;
    is_creator: boolean;
    is_candidate: boolean;
    is_winner: boolean;
    candidates: ElectionCandidate[];
    can: {
        nominate: boolean;
        consent: boolean;
        open: boolean;
        vote: boolean;
        close: boolean;
        respond: boolean;
    };
    winner?: ElectionMember | null;
    total_votes?: number;
}

export interface ElectionsIndexProps {
    group: {
        public_id: string;
        name: string;
        leader_user_id: number;
    };
    members: ElectionMember[];
    elections: ElectionItem[];
    onNominate?: (electionId: number, userId: number) => void;
    onConsent?: (electionId: number, consented: boolean) => void;
    onOpen?: (electionId: number) => void;
    onVote?: (electionId: number, candidateId: number) => void;
    onClose?: (electionId: number) => void;
    onRespond?: (electionId: number, accept: boolean) => void;
}

const STATUS_STYLES: Record<string, string> = {
    nominating: 'border-[#E6CFA3] bg-[#FDF6E7] text-[#8A5A00]',
    open: 'border-[#B8DEC9] bg-[#E2F2EB] text-[#26634E]',
    closed: 'border-[#9FB3C8] bg-[#E3ECF6] text-[#102A43]',
    accepted: 'border-[#B8DEC9] bg-[#E2F2EB] text-[#26634E]',
    declined: 'border-[#D9B8B8] bg-[#FDF2F2] text-[#7A2020]',
    tied: 'border-[#E6CFA3] bg-[#FDF6E7] text-[#8A5A00]',
};

export default function ElectionsIndex({
    group,
    members,
    elections,
    onNominate,
    onConsent,
    onOpen,
    onVote,
    onClose,
    onRespond,
}: ElectionsIndexProps) {
    const [closesAt, setClosesAt] = useState('');
    const [nomineeByElection, setNomineeByElection] = useState<Record<number, number>>({});
    const [voteByElection, setVoteByElection] = useState<Record<number, number>>({});
    const [statusMessage, setStatusMessage] = useState<string | null>(null);

    const handleCreateElection = (event: React.FormEvent) => {
        event.preventDefault();
        if (!closesAt) return;
        router.post(
            `/groups/${group.public_id}/elections`,
            { closes_at: closesAt },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setClosesAt('');
                    setStatusMessage('Leader election started.');
                },
            },
        );
    };

    const handleNominate = (electionId: number) => {
        const userId = nomineeByElection[electionId];
        if (!userId) return;
        if (onNominate) {
            onNominate(electionId, userId);
            setStatusMessage('Nomination submitted.');
            return;
        }
        router.post(
            `/groups/${group.public_id}/elections/${electionId}/nominate`,
            { user_id: userId },
            { preserveScroll: true, onSuccess: () => setStatusMessage('Nomination submitted.') },
        );
    };

    const handleConsent = (electionId: number, consented: boolean) => {
        if (onConsent) {
            onConsent(electionId, consented);
            setStatusMessage(consented ? 'Nomination accepted.' : 'Nomination declined.');
            return;
        }
        router.post(`/groups/${group.public_id}/elections/${electionId}/consent`, { consented }, { preserveScroll: true });
    };

    const handleOpen = (electionId: number) => {
        if (onOpen) {
            onOpen(electionId);
            setStatusMessage('Voting opened.');
            return;
        }
        router.post(`/groups/${group.public_id}/elections/${electionId}/open`, {}, { preserveScroll: true });
    };

    const handleVote = (electionId: number) => {
        const candidateId = voteByElection[electionId];
        if (!candidateId) return;
        if (onVote) {
            onVote(electionId, candidateId);
            setStatusMessage('Secret vote recorded.');
            return;
        }
        router.post(
            `/groups/${group.public_id}/elections/${electionId}/vote`,
            { candidate_id: candidateId },
            { preserveScroll: true, onSuccess: () => setStatusMessage('Secret vote recorded.') },
        );
    };

    const handleClose = (electionId: number) => {
        if (onClose) {
            onClose(electionId);
            setStatusMessage('Election closed.');
            return;
        }
        router.post(`/groups/${group.public_id}/elections/${electionId}/close`, {}, { preserveScroll: true });
    };

    const handleRespond = (electionId: number, accept: boolean) => {
        if (onRespond) {
            onRespond(electionId, accept);
            setStatusMessage(accept ? 'Leadership accepted.' : 'Leadership declined.');
            return;
        }
        router.post(`/groups/${group.public_id}/elections/${electionId}/respond`, { accept }, { preserveScroll: true });
    };

    return (
        <AppLayout
            breadcrumbs={[
                { title: group.name, href: `/groups/${group.public_id}` },
                { title: 'Elections', href: `/groups/${group.public_id}/elections` },
            ]}
        >
            <Head title={`Leader Elections — ${group.name}`} />

            <div className="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-3 border-b border-[#BCCCDC] pb-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight text-[#102A43]">Leader Elections</h1>
                        <p className="text-sm text-[#486581]">
                            Nominate willing candidates, vote secretly, and confirm the next leader of {group.name}.
                        </p>
                    </div>

                    <form onSubmit={handleCreateElection} className="flex flex-wrap items-end gap-2">
                        <div className="space-y-1">
                            <Label htmlFor="election-closes-at" className="text-xs text-[#486581]">
                                Voting Closes At
                            </Label>
                            <Input
                                id="election-closes-at"
                                type="datetime-local"
                                value={closesAt}
                                onChange={(e) => setClosesAt(e.target.value)}
                                className="min-h-[40px] border-[#BCCCDC] bg-white"
                            />
                        </div>
                        <Button type="submit" disabled={!closesAt} className="min-h-[40px] bg-[#102A43] text-white hover:bg-[#243B53]">
                            <Plus className="mr-1.5 h-4 w-4" />
                            Start Election
                        </Button>
                    </form>
                </header>

                {statusMessage && (
                    <div role="status" className="rounded-lg border border-[#B8DEC9] bg-[#E2F2EB] px-4 py-3 text-sm font-medium text-[#26634E]">
                        {statusMessage}
                    </div>
                )}

                {elections.length === 0 ? (
                    <div className="rounded-xl border border-dashed border-[#BCCCDC] bg-white p-10 text-center">
                        <Crown className="mx-auto h-6 w-6 text-[#7899B5]" />
                        <p className="mt-2 text-base font-medium text-[#102A43]">No leader elections yet</p>
                        <p className="mt-1 text-sm text-[#627D98]">Start a new election when your group is ready.</p>
                    </div>
                ) : (
                    <ul className="space-y-5">
                        {elections.map((election) => {
                            const resultsVisible = election.total_votes !== undefined;
                            const isOpen = election.status === 'open';
                            const isNominating = election.status === 'nominating';

                            return (
                                <li key={election.id} className="space-y-4 rounded-xl border border-[#BCCCDC] bg-white p-5">
                                    {/* Header */}
                                    <div className="flex flex-col gap-3 border-b border-[#D9E2EC] pb-3 sm:flex-row sm:items-center sm:justify-between">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h2 className="text-lg font-semibold text-[#102A43]">Leader Election #{election.id}</h2>
                                            <span
                                                className={`rounded-full border px-2.5 py-0.5 text-xs font-medium capitalize ${
                                                    STATUS_STYLES[election.status] ?? STATUS_STYLES.closed
                                                }`}
                                            >
                                                {election.status}
                                            </span>
                                            {election.closes_at && (
                                                <span className="font-mono text-xs text-[#627D98]">
                                                    Closes {election.closes_at.replace('T', ' ').slice(0, 16)}
                                                </span>
                                            )}
                                        </div>

                                        <div className="flex flex-wrap gap-2">
                                            {election.can.open && (
                                                <Button
                                                    type="button"
                                                    onClick={() => handleOpen(election.id)}
                                                    className="min-h-[40px] bg-[#102A43] text-white hover:bg-[#243B53]"
                                                >
                                                    <Vote className="mr-1.5 h-4 w-4" />
                                                    Open Voting
                                                </Button>
                                            )}
                                            {election.can.close && (
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    onClick={() => handleClose(election.id)}
                                                    className="min-h-[40px] border-[#BCCCDC] text-[#102A43]"
                                                >
                                                    <CheckCircle2 className="mr-1.5 h-4 w-4" />
                                                    Close Voting
                                                </Button>
                                            )}
                                        </div>
                                    </div>

                                    {/* Secret ballot notice */}
                                    {(isNominating || isOpen) && (
                                        <div className="flex items-center gap-2 rounded-lg border border-[#D9E2EC] bg-[#F8FAFC] px-3 py-2 text-xs text-[#486581]">
                                            <Lock className="h-3.5 w-3.5 text-[#7899B5]" />
                                            <span>
                                                {isNominating
                                                    ? 'Nomination stage — candidates must consent before appearing on the ballot.'
                                                    : 'Live vote counts are hidden until voting closes.'}
                                            </span>
                                        </div>
                                    )}

                                    {/* Nomination form */}
                                    {election.can.nominate && (
                                        <div className="flex flex-col gap-2 rounded-lg border border-[#D9E2EC] bg-[#F8FAFC] p-3 sm:flex-row sm:items-end">
                                            <div className="flex-1 space-y-1">
                                                <Label htmlFor={`nominate-${election.id}`} className="text-xs text-[#486581]">
                                                    Nominate a group member
                                                </Label>
                                                <select
                                                    id={`nominate-${election.id}`}
                                                    value={nomineeByElection[election.id] ?? ''}
                                                    onChange={(e) =>
                                                        setNomineeByElection((prev) => ({
                                                            ...prev,
                                                            [election.id]: Number(e.target.value),
                                                        }))
                                                    }
                                                    className="min-h-[40px] w-full rounded-lg border border-[#BCCCDC] bg-white px-3 text-sm text-[#102A43]"
                                                >
                                                    <option value="">Select member...</option>
                                                    {members.map((member) => (
                                                        <option key={member.id} value={member.id}>
                                                            {member.name}
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>
                                            <Button
                                                type="button"
                                                variant="outline"
                                                disabled={!nomineeByElection[election.id]}
                                                onClick={() => handleNominate(election.id)}
                                                className="min-h-[40px] border-[#BCCCDC] text-[#102A43]"
                                            >
                                                <UserPlus className="mr-1.5 h-4 w-4" />
                                                Nominate
                                            </Button>
                                        </div>
                                    )}

                                    {/* Candidate Consent prompt */}
                                    {election.can.consent && (
                                        <div className="flex flex-col gap-3 rounded-lg border border-[#E6CFA3] bg-[#FDF6E7] p-4 sm:flex-row sm:items-center sm:justify-between">
                                            <div className="flex items-center gap-2 text-sm font-medium text-[#8A5A00]">
                                                <UserCheck className="h-4 w-4" />
                                                <span>You have been nominated. Do you consent to run?</span>
                                            </div>
                                            <div className="flex gap-2">
                                                <Button
                                                    type="button"
                                                    onClick={() => handleConsent(election.id, true)}
                                                    className="min-h-[40px] bg-[#102A43] text-white hover:bg-[#243B53]"
                                                >
                                                    Accept Nomination
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    onClick={() => handleConsent(election.id, false)}
                                                    className="min-h-[40px] border-[#D9B8B8] text-[#7A2020]"
                                                >
                                                    Decline Nomination
                                                </Button>
                                            </div>
                                        </div>
                                    )}

                                    {/* Winner acceptance prompt */}
                                    {election.can.respond && (
                                        <div className="flex flex-col gap-3 rounded-lg border border-[#B8DEC9] bg-[#E2F2EB] p-4 sm:flex-row sm:items-center sm:justify-between">
                                            <div className="flex items-center gap-2 text-sm font-semibold text-[#26634E]">
                                                <Crown className="h-4 w-4" />
                                                <span>Congratulations! You won this election. Accept leadership?</span>
                                            </div>
                                            <div className="flex gap-2">
                                                <Button
                                                    type="button"
                                                    onClick={() => handleRespond(election.id, true)}
                                                    className="min-h-[40px] bg-[#26634E] text-white hover:bg-[#1D4D3D]"
                                                >
                                                    <CheckCircle2 className="mr-1.5 h-4 w-4" />
                                                    Accept Leadership
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    onClick={() => handleRespond(election.id, false)}
                                                    className="min-h-[40px] border-[#D9B8B8] bg-white text-[#7A2020]"
                                                >
                                                    <XCircle className="mr-1.5 h-4 w-4" />
                                                    Decline Leadership
                                                </Button>
                                            </div>
                                        </div>
                                    )}

                                    {/* Candidates / Ballot / Results */}
                                    <div className="space-y-2">
                                        {election.candidates.length === 0 ? (
                                            <p className="rounded-lg border border-dashed border-[#BCCCDC] px-4 py-3 text-sm text-[#627D98]">
                                                No candidates nominated yet.
                                            </p>
                                        ) : (
                                            election.candidates.map((candidate) => {
                                                const count = candidate.vote_count ?? 0;
                                                const total = election.total_votes ?? 0;
                                                const pct = total > 0 ? Math.round((count / total) * 100) : 0;
                                                const isWinner = resultsVisible && election.winner?.id === candidate.user_id;

                                                if (resultsVisible) {
                                                    return (
                                                        <div
                                                            key={candidate.id}
                                                            className={`space-y-1.5 rounded-lg border p-3 ${
                                                                isWinner ? 'border-[#B8DEC9] bg-[#F0F9F4]' : 'border-[#D9E2EC] bg-white'
                                                            }`}
                                                        >
                                                            <div className="flex items-center justify-between gap-2 text-sm">
                                                                <span className="font-medium text-[#102A43]">
                                                                    {candidate.name ?? 'Candidate'}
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

                                                if (isOpen) {
                                                    return (
                                                        <label
                                                            key={candidate.id}
                                                            className={`flex min-h-[44px] cursor-pointer items-center gap-3 rounded-lg border px-4 py-2.5 text-sm ${
                                                                voteByElection[election.id] === candidate.id
                                                                    ? 'border-[#102A43] bg-[#E3ECF6]/50'
                                                                    : 'border-[#D9E2EC] bg-white hover:border-[#7899B5]'
                                                            }`}
                                                        >
                                                            <input
                                                                type="radio"
                                                                name={`election-${election.id}`}
                                                                value={candidate.id}
                                                                disabled={!election.can.vote}
                                                                checked={voteByElection[election.id] === candidate.id}
                                                                onChange={() =>
                                                                    setVoteByElection((prev) => ({
                                                                        ...prev,
                                                                        [election.id]: candidate.id,
                                                                    }))
                                                                }
                                                            />
                                                            <span className="font-medium text-[#102A43]">{candidate.name ?? 'Candidate'}</span>
                                                        </label>
                                                    );
                                                }

                                                return (
                                                    <div
                                                        key={candidate.id}
                                                        className="flex items-center justify-between rounded-lg border border-[#D9E2EC] bg-[#F8FAFC] px-4 py-3 text-sm"
                                                    >
                                                        <span className="font-medium text-[#102A43]">{candidate.name ?? 'Candidate'}</span>
                                                        <span
                                                            className={`rounded-full border px-2.5 py-0.5 text-xs font-medium ${
                                                                candidate.consented
                                                                    ? 'border-[#B8DEC9] bg-[#E2F2EB] text-[#26634E]'
                                                                    : 'border-[#E6CFA3] bg-[#FDF6E7] text-[#8A5A00]'
                                                            }`}
                                                        >
                                                            {candidate.consented ? 'Consented' : 'Awaiting Consent'}
                                                        </span>
                                                    </div>
                                                );
                                            })
                                        )}
                                    </div>

                                    {isOpen && (
                                        <div className="flex justify-end">
                                            {election.has_voted ? (
                                                <span className="rounded-lg border border-[#B8DEC9] bg-[#E2F2EB] px-3 py-2 text-xs font-semibold text-[#26634E]">
                                                    Your ballot has been recorded
                                                </span>
                                            ) : election.can.vote ? (
                                                <Button
                                                    type="button"
                                                    disabled={!voteByElection[election.id]}
                                                    onClick={() => handleVote(election.id)}
                                                    className="min-h-[44px] bg-[#102A43] text-white hover:bg-[#243B53]"
                                                >
                                                    Cast Secret Vote
                                                </Button>
                                            ) : null}
                                        </div>
                                    )}
                                </li>
                            );
                        })}
                    </ul>
                )}
            </div>
        </AppLayout>
    );
}
