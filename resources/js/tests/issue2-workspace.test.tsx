import GroupsIndex from '@/pages/groups/index';
import GroupSettings from '@/pages/groups/settings';
import GroupWorkspace from '@/pages/groups/workspace';
import { fireEvent, render, screen } from '@testing-library/react';
import { type ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

// Mock Inertia and AppLayout for isolated unit/component testing
vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({ children, href, ...props }: { children: ReactNode; href: string }) => (
        <a href={href} {...props}>
            {children}
        </a>
    ),
    usePage: () => ({
        url: '/groups',
        props: {
            auth: {
                user: { id: 1, name: 'Alex Rivera', email: 'alex.rivera@university.edu' },
            },
        },
    }),
}));

vi.mock('@/layouts/app-layout', () => ({
    default: ({ children }: { children: ReactNode }) => <div data-testid="app-layout">{children}</div>,
}));

vi.mock('@/hooks/use-mobile', () => ({
    useIsMobile: () => false,
}));

describe('SCOLA Issue #2 Core Workspace & RBAC UI', () => {
    it('shows inline validation states for expired/revoked, archived, and duplicate join without a Full Group error', () => {
        render(<GroupsIndex />);

        fireEvent.click(screen.getByRole('button', { name: /join group/i }));
        const input = screen.getByLabelText(/invite code/i);

        fireEvent.change(input, { target: { value: 'EXPIRED-CODE' } });
        fireEvent.submit(input.closest('form')!);
        expect(screen.getByRole('alert')).toHaveTextContent(/Expired or Revoked Invite Code/i);

        fireEvent.change(input, { target: { value: 'ARCHIVED-GRP' } });
        fireEvent.submit(input.closest('form')!);
        expect(screen.getByRole('alert')).toHaveTextContent(/Archived Group/i);

        fireEvent.change(input, { target: { value: 'SCOLA-8F2K-991A' } });
        fireEvent.submit(input.closest('form')!);
        expect(screen.getByRole('alert')).toHaveTextContent(/Already a Member/i);
        expect(screen.queryByText(/Full Group/i)).not.toBeInTheDocument();
    });

    it('renders all 4 Kanban columns and hides mutation controls in read-only viewer mode', () => {
        render(
            <GroupWorkspace
                permissions={{
                    actorRole: 'read_only_viewer',
                    isGroupLeader: false,
                    isRoleLeader: false,
                    isReadOnlyViewer: true,
                    canCreateTask: false,
                    canManageRoles: false,
                    canManageInvites: false,
                }}
            />,
        );

        expect(screen.getAllByText('To Do').length).toBeGreaterThan(0);
        expect(screen.getAllByText('In Progress').length).toBeGreaterThan(0);
        expect(screen.getAllByText('For Review').length).toBeGreaterThan(0);
        expect(screen.getAllByText('Completed').length).toBeGreaterThan(0);
        expect(screen.getByText(/Read-Only Viewer Mode/i)).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: /new task/i })).not.toBeInTheDocument();
    });

    it('gates Group Leader-only Role Leader toggle, custom role CRUD, and invite codes in 02.4 Settings', () => {
        const { rerender } = render(<GroupSettings isGroupLeader={false} />);
        expect(screen.queryByText(/Invite Codes & Links/i)).not.toBeInTheDocument();
        expect(screen.queryByRole('button', { name: /create role/i })).not.toBeInTheDocument();

        rerender(<GroupSettings isGroupLeader={true} />);
        expect(screen.getByText(/Invite Codes & Links/i)).toBeInTheDocument();
        expect(screen.getByRole('button', { name: /create role/i })).toBeInTheDocument();
        expect(screen.getByRole('button', { name: /generate code/i })).toBeInTheDocument();
    });
});
