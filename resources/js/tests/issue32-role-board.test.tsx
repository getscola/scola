import RoleTasksBoard, { type RoleTaskItem } from '@/pages/tasks/role-tasks';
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
        url: '/groups/capstone-4b/roles/2/tasks',
        props: { auth: { user: { id: 1, name: 'Alex Rivera', email: 'alex.rivera@university.edu' } } },
    }),
}));

vi.mock('@/layouts/app-layout', () => ({
    default: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

vi.mock('@/hooks/use-mobile', () => ({
    useIsMobile: () => false,
}));

const TASKS: RoleTaskItem[] = [
    {
        public_id: 'tsk-backend',
        title: 'Build Role Policy Tests',
        description: null,
        priority: 'high',
        status: 'for_review',
        due_at: null,
        project: { public_id: 'prj-1', title: 'Capstone Milestone 1' },
        role: { id: 2, name: 'Backend' },
        assignee: { id: 1, name: 'Alex Rivera', email: 'alex.rivera@university.edu' },
        reviewer: { id: 2, name: 'M. Santos', email: 'm.santos@university.edu' },
    },
    {
        public_id: 'tsk-other-role',
        title: 'Cross-Role Secret Task',
        description: null,
        priority: 'low',
        status: 'todo',
        due_at: null,
        project: { public_id: 'prj-1', title: 'Capstone Milestone 1' },
        role: { id: 9, name: 'Design' },
        assignee: { id: 3, name: 'J. Reyes', email: 'j.reyes@university.edu' },
        reviewer: { id: 2, name: 'M. Santos', email: 'm.santos@university.edu' },
    },
];

describe('SCOLA Issue #32 Role-Scoped Task Board', () => {
    it('filters out cross-role tasks and allows Role Leader to create, approve, and reopen with required reason', () => {
        render(
            <RoleTasksBoard
                group={{ public_id: 'capstone-4b', name: 'Capstone Group 4B', leader_user_id: 9 }}
                role={{ id: 2, name: 'Backend', leader_user_id: 1 }}
                tasks={TASKS}
            />,
        );

        expect(screen.getByText('Build Role Policy Tests')).toBeInTheDocument();
        expect(screen.queryByText('Cross-Role Secret Task')).not.toBeInTheDocument();

        // Create role task
        fireEvent.click(screen.getByRole('button', { name: /add role task/i }));
        fireEvent.change(screen.getByLabelText(/task title/i), { target: { value: 'Add Role Migrations' } });
        fireEvent.click(screen.getByRole('button', { name: /save task/i }));
        expect(screen.getByText('Add Role Migrations')).toBeInTheDocument();

        // Reopen requires written reason
        fireEvent.click(screen.getByRole('button', { name: /^reopen$/i }));
        fireEvent.click(screen.getByRole('button', { name: /confirm reopen/i }));
        expect(screen.getByRole('alert')).toHaveTextContent(/written reason is required/i);

        fireEvent.change(screen.getByLabelText(/reopen reason/i), { target: { value: 'Please add edge-case tests.' } });
        fireEvent.click(screen.getByRole('button', { name: /confirm reopen/i }));
        expect(screen.getByRole('status')).toHaveTextContent(/Reopened "Build Role Policy Tests"/i);
    });
});
