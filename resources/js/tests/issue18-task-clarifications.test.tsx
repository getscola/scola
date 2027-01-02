import { fireEvent, render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', () => ({
    router: { post: vi.fn() },
}));

import { TaskClarificationTimeline, type ClarificationItem } from '@/components/task-clarification-timeline';

const mockClarifications: ClarificationItem[] = [
    {
        id: 2,
        question: 'Should we include APA 7th edition citations?',
        requester: { id: 10, name: 'Maria Santos', email: 'maria@uni.edu' },
        answer: null,
        answered_by: null,
        answered_at: null,
        created_at: '2027-01-02T09:00:00Z',
    },
    {
        id: 1,
        question: 'What is the minimum word count?',
        requester: { id: 10, name: 'Maria Santos', email: 'maria@uni.edu' },
        answer: 'At least 1,500 words excluding references.',
        answered_by: { id: 1, name: 'Alex Leader', email: 'alex@uni.edu' },
        answered_at: '2027-01-01T15:30:00Z',
        created_at: '2027-01-01T14:00:00Z',
    },
];

describe('TaskClarificationTimeline (Issue #18)', () => {
    it('renders questions chronologically and lets assigned members post a question', () => {
        const onAskQuestion = vi.fn();

        render(
            <TaskClarificationTimeline
                groupPublicId="grp-1"
                taskPublicId="task-1"
                canAsk={true}
                canAnswer={false}
                clarifications={mockClarifications}
                onAskQuestion={onAskQuestion}
            />,
        );

        const items = screen.getAllByRole('listitem');
        expect(items[0].textContent).toContain('What is the minimum word count?');
        expect(items[0].textContent).toContain('At least 1,500 words excluding references.');
        expect(items[1].textContent).toContain('Should we include APA 7th edition citations?');

        fireEvent.click(screen.getByRole('button', { name: /post question/i }));
        expect(screen.getByText(/please enter a clarification question/i)).toBeTruthy();

        fireEvent.change(screen.getByLabelText(/ask a clarification question/i), { target: { value: 'Is a PDF export required?' } });
        fireEvent.click(screen.getByRole('button', { name: /post question/i }));
        expect(onAskQuestion).toHaveBeenCalledWith('Is a PDF export required?');
    });

    it('lets group leaders post replies to unanswered questions', () => {
        const onAnswerQuestion = vi.fn();

        render(
            <TaskClarificationTimeline
                groupPublicId="grp-1"
                taskPublicId="task-1"
                canAsk={false}
                canAnswer={true}
                clarifications={mockClarifications}
                onAnswerQuestion={onAnswerQuestion}
            />,
        );

        fireEvent.change(screen.getByLabelText(/group leader reply/i), {
            target: { value: 'Yes, please use APA 7th edition.' },
        });
        fireEvent.click(screen.getByRole('button', { name: /post reply/i }));
        expect(onAnswerQuestion).toHaveBeenCalledWith(2, 'Yes, please use APA 7th edition.');
    });
});
