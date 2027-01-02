import Profile, { isValidMessengerUrl } from '@/pages/settings/profile';
import { fireEvent, render, screen } from '@testing-library/react';
import { type ReactNode, useState } from 'react';
import { describe, expect, it, vi } from 'vitest';

const mockPatch = vi.fn();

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
            patch: mockPatch,
            processing: false,
            errors: {},
            recentlySuccessful: true,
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

describe('SCOLA Issue #30 Profile Settings', () => {
    it('validates allowed HTTPS Messenger URL formats', () => {
        expect(isValidMessengerUrl('')).toBe(true);
        expect(isValidMessengerUrl('https://m.me/alex.rivera')).toBe(true);
        expect(isValidMessengerUrl('https://messenger.com/t/123456')).toBe(true);
        expect(isValidMessengerUrl('https://facebook.com/messages/t/123456')).toBe(true);

        expect(isValidMessengerUrl('http://m.me/alex.rivera')).toBe(false);
        expect(isValidMessengerUrl('https://example.com/alex')).toBe(false);
        expect(isValidMessengerUrl('https://m.me/')).toBe(false);
    });

    it('renders full name, read-only school email, Messenger link, and save confirmation without Delete Account', () => {
        render(<Profile mustVerifyEmail={false} />);

        expect(screen.getByLabelText(/full name/i)).toHaveValue('Alex Rivera');
        expect(screen.getByLabelText(/school email/i)).toHaveAttribute('readonly');
        expect(screen.getByLabelText(/optional personal messenger link/i)).toHaveValue('https://m.me/alex.rivera');
        expect(screen.getByRole('status')).toHaveTextContent(/Profile saved successfully/i);
        expect(screen.queryByText(/delete account/i)).not.toBeInTheDocument();
    });

    it('shows inline validation error when an invalid Messenger URL is entered', () => {
        render(<Profile mustVerifyEmail={false} />);

        const input = screen.getByLabelText(/optional personal messenger link/i);
        fireEvent.change(input, { target: { value: 'https://invalid-site.com/user' } });

        expect(input).toHaveAttribute('aria-invalid', 'true');
        expect(screen.getByText(/valid HTTPS link from m\.me/i)).toBeInTheDocument();
        expect(screen.getByRole('button', { name: /save profile/i })).toBeDisabled();
    });
});
