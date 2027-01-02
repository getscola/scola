import { fireEvent, render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', () => ({
    router: { post: vi.fn() },
}));

import { DeadlineExtensionPanel, type ExtensionRequestItem } from '@/components/deadline-extension-panel';

const pendingRequests: ExtensionRequestItem[] = [
    {
        id: 7,
        proposed_due_at: '2027-01-15T00:00:00Z',
        reason: 'Waiting for lab dataset approval from adviser.',
        status: 'pending',
        requester: { id: 10, name: 'Maria Santos', email: 'maria@uni.edu' },
        decider: null,
        decided_at: null,
        created_at: '2027-01-01T10:00:00Z',
    },
];

describe('DeadlineExtensionPanel (Issue #16)', () => {
    it('validates required date and reason before submitting an extension request', () => {
        const onSubmitRequest = vi.fn();

        render(
            <DeadlineExtensionPanel
                groupPublicId="grp-1"
                taskPublicId="task-1"
                currentDueAt="2027-01-10T00:00:00Z"
                canRequest={true}
                canDecide={false}
                requests={[]}
                onSubmitRequest={onSubmitRequest}
            />,
        );

        fireEvent.click(screen.getByRole('button', { name: /submit request/i }));
        expect(screen.getByText(/select a proposed due date/i)).toBeTruthy();
        expect(onSubmitRequest).not.toHaveBeenCalled();

        fireEvent.change(screen.getByLabelText(/proposed due date/i), {
            target: { value: '2027-01-18' },
        });
        fireEvent.click(screen.getByRole('button', { name: /submit request/i }));
        expect(screen.getByText(/written reason is required/i)).toBeTruthy();
        expect(onSubmitRequest).not.toHaveBeenCalled();

        fireEvent.change(screen.getByLabelText(/reason/i), {
            target: { value: 'Need extra time for citation verification.' },
        });
        fireEvent.click(screen.getByRole('button', { name: /submit request/i }));
        expect(onSubmitRequest).toHaveBeenCalledWith({
            proposed_due_at: '2027-01-18',
            reason: 'Need extra time for citation verification.',
        });
        expect(screen.getByText(/deadline extension request submitted/i)).toBeTruthy();
    });

    it('lets group leaders approve or reject pending extension requests', () => {
        const onDecideRequest = vi.fn();

        render(
            <DeadlineExtensionPanel
                groupPublicId="grp-1"
                taskPublicId="task-1"
                currentDueAt="2027-01-10T00:00:00Z"
                canRequest={false}
                canDecide={true}
                requests={pendingRequests}
                onDecideRequest={onDecideRequest}
            />,
        );

        fireEvent.click(screen.getByRole('button', { name: /approve/i }));
        expect(onDecideRequest).toHaveBeenCalledWith(7, 'approved');
        expect(screen.getByText(/deadline extension request approved/i)).toBeTruthy();

        fireEvent.click(screen.getByRole('button', { name: /reject/i }));
        expect(onDecideRequest).toHaveBeenCalledWith(7, 'rejected');
        expect(screen.getByText(/deadline extension request rejected/i)).toBeTruthy();
    });
});
