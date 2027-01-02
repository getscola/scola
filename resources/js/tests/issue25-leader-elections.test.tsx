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

import ElectionsIndex, { type ElectionItem } from '@/pages/elections/index';

const sampleElections: ElectionItem[] = [
    {
        id: 1,
        status: 'nominating',
        closes_at: '2027-01-12T18:00:00Z',
        closed_at: null,
        created_at: '2027-01-02T08:00:00Z',
        updated_at: '2027-01-02T08:00:00Z',
        created_by: { id: 1, name: 'Alex Leader', email: 'alex@uni.edu' },
        has_voted: false,
        is_creator: true,
        is_candidate: true,
        is_winner: false,
        candidates: [{ id: 10, user_id: 2, name: 'Maria Santos', email: 'maria@uni.edu', consented: false }],
        can: {
            nominate: true,
            consent: true,
            open: true,
            vote: false,
            close: false,
            respond: false,
        },
    },
    {
        id: 2,
        status: 'closed',
        closes_at: '2027-01-01T18:00:00Z',
        closed_at: '2027-01-01T18:00:00Z',
        created_at: '2026-12-28T08:00:00Z',
        updated_at: '2027-01-01T18:00:00Z',
        created_by: { id: 1, name: 'Alex Leader', email: 'alex@uni.edu' },
        has_voted: true,
        is_creator: false,
        is_candidate: true,
        is_winner: true,
        winner: { id: 2, name: 'Maria Santos', email: 'maria@uni.edu' },
        total_votes: 5,
        candidates: [
            { id: 20, user_id: 2, name: 'Maria Santos', email: 'maria@uni.edu', consented: true, vote_count: 4 },
            { id: 21, user_id: 3, name: 'Ben Cruz', email: 'ben@uni.edu', consented: true, vote_count: 1 },
        ],
        can: {
            nominate: false,
            consent: false,
            open: false,
            vote: false,
            close: false,
            respond: true,
        },
    },
];

describe('ElectionsIndex (Issue #25)', () => {
    it('supports candidate consent, opening voting, winner acceptance, and final results display', () => {
        const onConsent = vi.fn();
        const onOpen = vi.fn();
        const onRespond = vi.fn();

        render(
            <ElectionsIndex
                group={{ public_id: 'grp-1', name: 'Capstone Team', leader_user_id: 1 }}
                members={[
                    { id: 2, name: 'Maria Santos', email: 'maria@uni.edu' },
                    { id: 3, name: 'Ben Cruz', email: 'ben@uni.edu' },
                ]}
                elections={sampleElections}
                onConsent={onConsent}
                onOpen={onOpen}
                onRespond={onRespond}
            />,
        );

        expect(screen.getByText(/you have been nominated/i)).toBeTruthy();
        expect(screen.getByText(/congratulations! you won this election/i)).toBeTruthy();
        expect(screen.getByText(/4 votes \(80%\)/)).toBeTruthy();

        fireEvent.click(screen.getByRole('button', { name: /accept nomination/i }));
        expect(onConsent).toHaveBeenCalledWith(1, true);

        fireEvent.click(screen.getByRole('button', { name: /open voting/i }));
        expect(onOpen).toHaveBeenCalledWith(1);

        fireEvent.click(screen.getByRole('button', { name: /accept leadership/i }));
        expect(onRespond).toHaveBeenCalledWith(2, true);
    });
});
