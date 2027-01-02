import { fireEvent, render, screen } from '@testing-library/react';
import type { ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', () => ({
    Head: ({ title }: { title: string }) => <title>{title}</title>,
    router: { post: vi.fn() },
    Link: ({ children, href }: { children: ReactNode; href: string }) => <a href={href}>{children}</a>,
}));

vi.mock('@/layouts/app-layout', () => ({
    default: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

import ReviewWorkspace, { type ReviewTaskItem } from '@/pages/tasks/review-workspace';

const mockTasks: ReviewTaskItem[] = [
    {
        public_id: 'task-1',
        title: 'Literature Review Draft',
        description: 'Summarize 5 peer-reviewed sources.',
        priority: 'high',
        status: 'For Review',
        due_at: '2027-01-10T00:00:00Z',
        assignee: { id: 10, name: 'Maria Santos', email: 'maria@uni.edu' },
        reviewer: { id: 2, name: 'Alex Reviewer', email: 'alex@uni.edu' },
        submissions: [
            {
                public_id: 'sub-1',
                version: 2,
                original_name: 'lit-review-v2.pdf',
                mime_type: 'application/pdf',
                size_bytes: 204800,
                created_at: '2027-01-01T12:00:00Z',
            },
        ],
        feedback: [
            {
                id: 1,
                action_type: 'note',
                body: 'Initial citations look solid.',
                author: { id: 2, name: 'Alex Reviewer', email: 'alex@uni.edu' },
                created_at: '2027-01-01T14:00:00Z',
            },
        ],
    },
    {
        public_id: 'task-2',
        title: 'Completed Methodology Section',
        description: 'Finalized research methodology.',
        priority: 'medium',
        status: 'Completed',
        due_at: '2027-01-05T00:00:00Z',
        assignee: { id: 11, name: 'Ben Cruz', email: 'ben@uni.edu' },
        reviewer: { id: 99, name: 'Other Reviewer', email: 'other@uni.edu' },
        submissions: [],
        feedback: [],
    },
];

describe('ReviewWorkspace (Issue #14)', () => {
    it('shows only tasks assigned to the reviewer for non-leaders', () => {
        render(<ReviewWorkspace group={{ public_id: 'grp-1', name: 'Thesis Team' }} viewerId={2} isLeader={false} tasks={mockTasks} />);

        expect(screen.getAllByText('Literature Review Draft').length).toBeGreaterThan(0);
        expect(screen.getByText('lit-review-v2.pdf')).toBeTruthy();
        expect(screen.getByText('Initial citations look solid.')).toBeTruthy();
        expect(screen.queryByText('Completed Methodology Section')).toBeNull();
    });

    it('lets leaders view all tasks and requires a written reason when reopening', () => {
        const onFeedback = vi.fn();

        render(
            <ReviewWorkspace
                group={{ public_id: 'grp-1', name: 'Thesis Team' }}
                viewerId={1}
                isLeader={true}
                tasks={mockTasks}
                onFeedback={onFeedback}
            />,
        );

        expect(screen.getByText('Completed Methodology Section')).toBeTruthy();

        // Approve the first task
        fireEvent.click(screen.getByRole('button', { name: /approve/i }));
        expect(onFeedback).toHaveBeenCalledWith('task-1', {
            action_type: 'approve',
            body: 'Approved and marked Completed.',
        });

        // Switch to completed task and try reopening without reason
        fireEvent.click(
            screen.getByRole('button', {
                name: /Completed Methodology Section/i,
            }),
        );
        fireEvent.click(screen.getByRole('button', { name: /reopen task/i }));
        fireEvent.click(screen.getByRole('button', { name: /confirm reopen/i }));
        expect(screen.getByText(/written reason is required/i)).toBeTruthy();

        // Provide written reason and submit
        fireEvent.change(screen.getByLabelText(/written reason/i), { target: { value: 'Missing sampling table in section 3.' } });
        fireEvent.click(screen.getByRole('button', { name: /confirm reopen/i }));
        expect(onFeedback).toHaveBeenCalledWith('task-2', {
            action_type: 'reopen',
            body: 'Missing sampling table in section 3.',
        });
    });
});
