import { fireEvent, render, screen } from '@testing-library/react';
import type { ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

const mockPost = vi.fn();

vi.mock('@inertiajs/react', () => ({
    Head: ({ title }: { title: string }) => <title>{title}</title>,
    Link: ({ children, href }: { children: ReactNode; href: string }) => <a href={href}>{children}</a>,
    router: { post: (...args: unknown[]) => mockPost(...args) },
}));

vi.mock('@/layouts/app-layout', () => ({
    default: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

import NotificationsIndex, { type NotificationRecord } from '@/pages/notifications/index';

const sampleNotifications: NotificationRecord[] = [
    {
        id: 'notif-1',
        type: 'task_assigned',
        message: 'You were assigned "Write API Validation Spec".',
        target_url: '/groups/grp-1/tasks/task-1',
        read_at: null,
        created_at: '2027-01-02T09:00:00Z',
    },
    {
        id: 'notif-2',
        type: 'task_approved',
        message: 'Your submission for "ERD Schema" was approved.',
        target_url: '/groups/grp-1/tasks/task-2',
        read_at: '2027-01-01T15:00:00Z',
        created_at: '2027-01-01T12:00:00Z',
    },
];

describe('NotificationsIndex (Issue #20)', () => {
    it('renders read/unread states, filters unread, and posts mark-read actions', () => {
        mockPost.mockClear();

        render(<NotificationsIndex notifications={{ data: sampleNotifications }} filters={{ unread: false }} />);

        expect(screen.getByText('All (2)')).toBeTruthy();
        expect(screen.getByText('Unread (1)')).toBeTruthy();
        expect(screen.getByText(/Write API Validation Spec/)).toBeTruthy();
        expect(screen.getByText(/ERD Schema/)).toBeTruthy();

        const openLinks = screen.getAllByRole('link', { name: 'Open' });
        expect(openLinks[0].getAttribute('href')).toBe('/groups/grp-1/tasks/task-1');

        fireEvent.click(screen.getByRole('button', { name: 'Unread (1)' }));
        expect(screen.queryByText(/ERD Schema/)).toBeNull();

        fireEvent.click(screen.getByRole('button', { name: 'Mark read' }));
        expect(mockPost).toHaveBeenCalledWith('/notifications/notif-1/read', {}, { preserveScroll: true });

        fireEvent.click(screen.getByRole('button', { name: 'Mark all as read' }));
        expect(mockPost).toHaveBeenCalledWith('/notifications/read-all', {}, { preserveScroll: true });
    });
});
