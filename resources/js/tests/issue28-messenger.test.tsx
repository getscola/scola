import { MessengerLinkBadge } from '@/components/messenger-link-badge';
import { getSafeMessengerUrl } from '@/lib/messenger';
import Profile from '@/pages/settings/profile';
import { fireEvent, render, screen } from '@testing-library/react';
import { type ReactNode, useState } from 'react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({ children, href, ...props }: { children: ReactNode; href: string }) => (
        <a href={href} {...props}>
            {children}
        </a>
    ),
    usePage: () => ({
        url: '/settings/profile',
        props: {
            auth: {
                user: {
                    id: 1,
                    name: 'Alex Rivera',
                    email: 'alex.rivera@university.edu',
                    email_verified_at: '2026-12-26T00:00:00Z',
                    messenger_url: 'https://m.me/alex.rivera',
                },
            },
        },
    }),
    useForm: (initial: Record<string, unknown>) => {
        const [data, setDataState] = useState(initial);
        return {
            data,
            setData: (key: string, value: unknown) => setDataState((prev) => ({ ...prev, [key]: value })),
            patch: vi.fn(),
            processing: false,
            errors: {},
            recentlySuccessful: false,
        };
    },
}));

vi.mock('@/layouts/app-layout', () => ({
    default: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

vi.mock('@/layouts/settings/layout', () => ({
    default: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

(globalThis as unknown as { route: (name: string) => string }).route = (name: string) => `/${name}`;

describe('SCOLA Issue #28 Personal Messenger Link & Peer View', () => {
    it('allows adding, updating, and clearing the optional Messenger link', () => {
        render(<Profile mustVerifyEmail={false} />);

        const input = screen.getByLabelText(/optional personal messenger link/i);
        expect(input).toHaveValue('https://m.me/alex.rivera');

        fireEvent.change(input, { target: { value: 'https://messenger.com/t/998877' } });
        expect(input).toHaveValue('https://messenger.com/t/998877');

        fireEvent.click(screen.getByRole('button', { name: /clear/i }));
        expect(input).toHaveValue('');
    });

    it('opens valid peer Messenger links safely in a new tab and rejects unsafe URLs', () => {
        expect(getSafeMessengerUrl('javascript:alert(1)')).toBeNull();
        expect(getSafeMessengerUrl('http://m.me/alex')).toBeNull();
        expect(getSafeMessengerUrl('https://evil.com/t/123')).toBeNull();

        const { rerender } = render(<MessengerLinkBadge url="https://m.me/m.santos" name="M. Santos" />);
        const link = screen.getByRole('link', { name: /open m\. santos's messenger link/i });
        expect(link).toHaveAttribute('href', 'https://m.me/m.santos');
        expect(link).toHaveAttribute('target', '_blank');
        expect(link).toHaveAttribute('rel', 'noopener noreferrer');

        rerender(<MessengerLinkBadge url="javascript:alert(1)" name="Bad" />);
        expect(screen.queryByRole('link')).not.toBeInTheDocument();
        expect(screen.getByText('No link')).toBeInTheDocument();
    });
});
