import GroupWorkspace from '@/pages/groups/show';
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
        url: '/groups/capstone-4b',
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

vi.mock('@/hooks/use-mobile', () => ({
    useIsMobile: () => false,
}));

describe('SCOLA Issue #8 Group Workspace, Project Overview & Leader Task Board', () => {
    it('shows only own assigned tasks and hides project management controls and counts for Group Members', () => {
        render(
            <GroupWorkspace
                currentUserName="Alex Rivera"
                permissions={{
                    actorRole: 'member',
                    isGroupLeader: false,
                    isRoleLeader: false,
                    isReadOnlyViewer: false,
                    canCreateTask: false,
                    canManageRoles: false,
                    canManageInvites: false,
                }}
            />,
        );

        // Project metadata is visible
        expect(screen.getByRole('heading', { name: 'Milestone 1: System Architecture' })).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: /new project/i })).not.toBeInTheDocument();
        expect(screen.queryByRole('button', { name: /^edit$/i })).not.toBeInTheDocument();
        expect(screen.queryByRole('button', { name: /^archive$/i })).not.toBeInTheDocument();

        // Only Alex Rivera's assigned tasks appear; peer tasks are hidden
        expect(screen.getAllByText('Write Access Request Approval Tests').length).toBeGreaterThan(0);
        expect(screen.queryByText('Prepare Literature Matrix Summary')).not.toBeInTheDocument();
        expect(screen.queryByText('Build Responsive Kanban Filters')).not.toBeInTheDocument();
    });

    it('allows Group Leader to create, edit, and archive projects', () => {
        render(<GroupWorkspace />);

        // Create
        fireEvent.click(screen.getByRole('button', { name: /new project/i }));
        fireEvent.change(screen.getByLabelText(/project title/i), { target: { value: 'Milestone 3: QA' } });
        fireEvent.change(screen.getByLabelText(/target deadline/i), { target: { value: 'Dec 10' } });
        fireEvent.click(screen.getByRole('button', { name: /create project/i }));
        expect(screen.getByRole('heading', { name: 'Milestone 3: QA' })).toBeInTheDocument();

        // Edit
        fireEvent.click(screen.getAllByRole('button', { name: /^edit$/i })[0]);
        fireEvent.change(screen.getByLabelText(/project title/i), { target: { value: 'Milestone 3: Final QA' } });
        fireEvent.click(screen.getByRole('button', { name: /save changes/i }));
        expect(screen.getByRole('heading', { name: 'Milestone 3: Final QA' })).toBeInTheDocument();

        // Archive
        fireEvent.click(screen.getAllByRole('button', { name: /^archive$/i })[0]);
        expect(screen.getByText(/Archive Project\?/i)).toBeInTheDocument();
        fireEvent.click(screen.getByRole('button', { name: /confirm archive/i }));
        expect(screen.getByText(/Archived project "Milestone 3: Final QA"/i)).toBeInTheDocument();
    });

    it('prevents selecting the task assignee as the Assigned Reviewer', () => {
        render(<GroupWorkspace memberOptions={['Alex Rivera', 'M. Santos', 'J. Reyes']} />);

        fireEvent.click(screen.getByRole('button', { name: /new task/i }));

        const assigneeSelect = screen.getByLabelText(/single assignee/i) as HTMLSelectElement;
        const reviewerSelect = screen.getByLabelText(/assigned reviewer/i) as HTMLSelectElement;

        // Default assignee is Alex Rivera, so Alex Rivera must be disabled in Reviewer dropdown
        const alexReviewerOption = Array.from(reviewerSelect.options).find((o) => o.value === 'Alex Rivera')!;
        expect(alexReviewerOption.disabled).toBe(true);

        // Changing assignee to M. Santos auto-switches reviewer away from M. Santos and disables it
        fireEvent.change(assigneeSelect, { target: { value: 'M. Santos' } });
        expect(reviewerSelect.value).not.toBe('M. Santos');
        const santosReviewerOption = Array.from(reviewerSelect.options).find((o) => o.value === 'M. Santos')!;
        expect(santosReviewerOption.disabled).toBe(true);
    });
});
