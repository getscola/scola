import Dashboard from '@/pages/dashboard';
import ErrorPage from '@/pages/error';
import MyTasks, { type MyTaskItem } from '@/pages/tasks/my-tasks';
import { fireEvent, render, screen } from '@testing-library/react';
import { type ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({ children, href, ...props }: { children: ReactNode; href: string }) => (
        <a href={href} {...props}>
            {children}
        </a>
    ),
    usePage: () => ({
        url: '/dashboard',
        props: {
            auth: {
                user: { id: 1, name: 'Alex Rivera', email: 'alex.rivera@university.edu' },
            },
        },
    }),
}));

vi.mock('@/layouts/app-layout', () => ({
    default: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

const SAMPLE_MY_TASKS: MyTaskItem[] = [
    {
        public_id: 'tsk-1',
        title: 'Write API Validation Spec',
        description: null,
        priority: 'high',
        status: 'todo',
        due_at: '2026-12-30T00:00:00Z',
        project: { public_id: 'prj-1', title: 'Capstone Milestone 2' },
        role: { id: 2, name: 'Backend' },
        reviewer: { id: 3, name: 'M. Santos', email: 'm.santos@university.edu' },
    },
];

describe('SCOLA Issue #10 My Tasks, Status Controls & Access-Denied Screen', () => {
    it('transitions a task To Do -> In Progress -> For Review on My Tasks view', () => {
        render(<MyTasks group={{ public_id: 'capstone-4b', name: 'Capstone Group 4B', leader_user_id: 9 }} tasks={SAMPLE_MY_TASKS} />);

        expect(screen.getByText('Write API Validation Spec')).toBeInTheDocument();
        expect(screen.getByText('High')).toBeInTheDocument();
        expect(screen.getByText('To Do', { selector: 'span' })).toBeInTheDocument();

        fireEvent.click(screen.getByRole('button', { name: /start task/i }));
        expect(screen.getByRole('status')).toHaveTextContent(/In Progress/i);

        fireEvent.click(screen.getByRole('button', { name: /submit for review/i }));
        expect(screen.getByRole('status')).toHaveTextContent(/For Review/i);
    });

    it('provides 1-click status transition controls right on the Dashboard', () => {
        render(<Dashboard />);

        fireEvent.click(screen.getByRole('button', { name: /start task/i }));
        expect(screen.getByRole('status')).toHaveTextContent(/In Progress/i);
    });

    it('renders generic 403 and 404 error screens without leaking private task metadata', () => {
        const { rerender } = render(<ErrorPage status={403} />);
        expect(screen.getByRole('heading', { name: /access denied/i })).toBeInTheDocument();
        expect(screen.getByText(/ERROR 403/i)).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /go to dashboard/i })).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /back to home/i })).toBeInTheDocument();

        rerender(<ErrorPage status={404} />);
        expect(screen.getByRole('heading', { name: /page not found/i })).toBeInTheDocument();
        expect(screen.getByText(/ERROR 404/i)).toBeInTheDocument();
    });
});
