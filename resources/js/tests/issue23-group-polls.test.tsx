import { fireEvent, render, screen } from '@testing-library/react';
import type { ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', () => ({
    Head: ({ title }: { title: string }) => <title>{title}</title>,
    Link: ({ children, href }: { children: ReactNode; href: string }) => <a href={href}>{children}</a>,
    router: { post: vi.fn() },
}));

vi.mock('@/layouts/app-layout', () => ({
    default: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

import PollsIndex, { type PollItem } from '@/pages/polls/index';

const samplePolls: PollItem[] = [
    {
        id: 1,
        question: 'When should we hold our mock defense?',
        rule: 'majority',
        status: 'open',
        closes_at: '2027-01-10T18:00:00Z',
        closed_at: null,
        created_at: '2027-01-02T08:00:00Z',
        creator: { id: 1, name: 'Alex Leader' },
        can_manage: true,
        has_voted: false,
        options: [
            { id: 10, label: 'Friday 3 PM' },
            { id: 11, label: 'Saturday 10 AM' },
        ],
    },
    {
        id: 2,
        question: 'Use PostgreSQL for production?',
        rule: 'unanimous',
        status: 'closed',
        closes_at: '2027-01-01T18:00:00Z',
        closed_at: '2027-01-01T18:00:00Z',
        created_at: '2026-12-28T08:00:00Z',
        creator: { id: 1, name: 'Alex Leader' },
        can_manage: false,
        has_voted: true,
        total_votes: 4,
        outcome: 'passed',
        winning_option_id: 20,
        options: [
            { id: 20, label: 'Yes', votes_count: 4 },
            { id: 21, label: 'No', votes_count: 0 },
        ],
    },
];

describe('PollsIndex (Issue #23)', () => {
    it('hides live counts on open polls, shows outcome on closed polls, and supports voting/closing', () => {
        const onVote = vi.fn();
        const onClosePoll = vi.fn();

        render(
            <PollsIndex
                group={{ public_id: 'grp-1', name: 'Capstone Team', leader_user_id: 1 }}
                polls={samplePolls}
                onVote={onVote}
                onClosePoll={onClosePoll}
            />,
        );

        expect(screen.getByText(/live vote counts are hidden while this poll is open/i)).toBeTruthy();
        expect(screen.getByText('Outcome: passed')).toBeTruthy();
        expect(screen.getByText(/4 votes \(100%\)/)).toBeTruthy();

        fireEvent.click(screen.getByLabelText('Saturday 10 AM'));
        fireEvent.click(screen.getByRole('button', { name: /submit secret vote/i }));
        expect(onVote).toHaveBeenCalledWith(1, 11);

        fireEvent.click(screen.getByRole('button', { name: /close poll/i }));
        expect(onClosePoll).toHaveBeenCalledWith(1);
    });
});
