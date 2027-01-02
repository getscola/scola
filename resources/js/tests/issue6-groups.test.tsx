import GroupsIndex from '@/pages/groups/index';
import GroupSettings from '@/pages/groups/settings';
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
        url: '/groups',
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

describe('SCOLA Issue #6 My Groups & Group Settings', () => {
    it('renders backend my_groups prop cleanly on GroupsIndex', () => {
        render(
            <GroupsIndex
                my_groups={[
                    { public_id: 'grp-alpha', name: 'Alpha Thesis Group', is_leader: true },
                    { public_id: 'grp-beta', name: 'Beta Research Lab', is_leader: false },
                ]}
            />,
        );

        expect(screen.getByText('Alpha Thesis Group')).toBeInTheDocument();
        expect(screen.getByText('Beta Research Lab')).toBeInTheDocument();
    });

    it('supports copying both invite code and invite link with confirmation feedback', () => {
        const writeText = vi.fn().mockResolvedValue(undefined);
        Object.assign(navigator, { clipboard: { writeText } });

        render(<GroupSettings isGroupLeader />);

        fireEvent.click(screen.getByRole('button', { name: /copy code/i }));
        expect(writeText).toHaveBeenCalledWith('SCOLA-8F2K-991A');
        expect(screen.getByRole('button', { name: /^copied$/i })).toBeInTheDocument();

        fireEvent.click(screen.getByRole('button', { name: /copy link/i }));
        expect(writeText).toHaveBeenCalledWith('https://scola.app/invites/SCOLA-8F2K-991A');
        expect(screen.getByRole('button', { name: /link copied/i })).toBeInTheDocument();
    });

    it('gates member removal and leadership transfer behind Group Leader role with confirmation modals', () => {
        const { rerender } = render(<GroupSettings isGroupLeader={false} />);
        expect(screen.queryByText(/Leadership & Member Management/i)).not.toBeInTheDocument();
        expect(screen.queryByRole('button', { name: /transfer leadership/i })).not.toBeInTheDocument();

        rerender(<GroupSettings isGroupLeader />);
        expect(screen.getByText(/Leadership & Member Management/i)).toBeInTheDocument();

        // Confirm member removal
        fireEvent.click(screen.getAllByRole('button', { name: /^remove$/i })[0]);
        expect(screen.getByText(/Remove Member\?/i)).toBeInTheDocument();
        fireEvent.click(screen.getByRole('button', { name: /confirm remove/i }));
        expect(screen.getByText(/has been removed from the group/i)).toBeInTheDocument();

        // Confirm leadership transfer
        fireEvent.click(screen.getAllByRole('button', { name: /transfer leadership/i })[0]);
        expect(screen.getByText(/Transfer Group Leadership\?/i)).toBeInTheDocument();
        fireEvent.click(screen.getByRole('button', { name: /confirm transfer/i }));
        expect(screen.getByText(/Group leadership transferred to/i)).toBeInTheDocument();
    });

    it('shows archive warning in Leave Group confirmation modal for the last member', () => {
        render(
            <GroupSettings
                isGroupLeader
                initialMembers={[
                    {
                        id: 'solo-1',
                        name: 'Alex Rivera',
                        email: 'alex.rivera@university.edu',
                        isGroupLeader: true,
                        messengerLink: null,
                        roleIds: [],
                        roleLeaderForIds: [],
                    },
                ]}
            />,
        );

        fireEvent.click(screen.getByRole('button', { name: /leave & archive group/i }));
        expect(screen.getByText(/Leave & Archive Group\?/i)).toBeInTheDocument();
        fireEvent.click(screen.getByRole('button', { name: /leave & archive$/i }));
        expect(screen.getByText(/the group has been archived/i)).toBeInTheDocument();
    });
});
