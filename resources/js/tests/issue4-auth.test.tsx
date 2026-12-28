import Login from '@/pages/auth/login';
import Register from '@/pages/auth/register';
import ResetPassword from '@/pages/auth/reset-password';
import VerifyEmail from '@/pages/auth/verify-email';
import { fireEvent, render, screen } from '@testing-library/react';
import { type ReactNode, useState } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const mockPageErrors: Record<string, string> = {};
const mockFormErrors: Record<string, string> = {};

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({ children, href, ...props }: { children: ReactNode; href: string }) => (
        <a href={href} {...props}>
            {children}
        </a>
    ),
    usePage: () => ({
        url: '/login',
        props: {
            auth: { user: null },
            errors: mockPageErrors,
        },
    }),
    useForm: (initial: Record<string, unknown>) => {
        const [data, setDataState] = useState(initial);
        return {
            data,
            setData: (key: string, value: unknown) => setDataState((prev) => ({ ...prev, [key]: value })),
            post: vi.fn(),
            processing: false,
            errors: mockFormErrors,
            reset: vi.fn(),
        };
    },
}));

vi.mock('@/layouts/auth-layout', () => ({
    default: ({ children, title }: { children: ReactNode; title?: string }) => (
        <div>
            {title && <h1>{title}</h1>}
            {children}
        </div>
    ),
}));

// Stub global Ziggy route helper and ResizeObserver (used by Radix Checkbox in jsdom)
(globalThis as unknown as { route: (name: string) => string }).route = (name: string) => `/${name}`;
globalThis.ResizeObserver = class {
    observe() {}
    unobserve() {}
    disconnect() {}
};

describe('SCOLA Issue #4 Auth Inline Validation & Error States', () => {
    beforeEach(() => {
        Object.keys(mockPageErrors).forEach((k) => delete mockPageErrors[k]);
        Object.keys(mockFormErrors).forEach((k) => delete mockFormErrors[k]);
    });

    it('renders canceled or failed Google sign-in error banner on Login', () => {
        mockPageErrors.google = 'Google sign-in was canceled or denied.';
        render(<Login canResetPassword />);

        expect(screen.getByRole('alert')).toHaveTextContent(/Google sign-in was canceled or denied/i);
    });

    it('renders invalid credentials inline error state on Login', () => {
        mockFormErrors.email = 'These credentials do not match our records.';
        render(<Login canResetPassword />);

        expect(screen.getByLabelText(/school email/i)).toHaveAttribute('aria-invalid', 'true');
        expect(screen.getByText(/These credentials do not match our records/i)).toBeInTheDocument();
    });

    it('shows live weak-to-strong password requirements feedback on Register', () => {
        render(<Register />);

        const passwordInput = screen.getByLabelText(/^password$/i);
        expect(screen.getByText(/At least 8 characters/i)).toBeInTheDocument();
        expect(screen.getByText(/At least 1 letter/i)).toBeInTheDocument();
        expect(screen.getByText(/At least 1 number/i)).toBeInTheDocument();

        fireEvent.change(passwordInput, { target: { value: 'abc' } });
        expect(screen.getByText(/At least 1 letter/i).closest('li')).toHaveClass('text-[#26634e]');
        expect(screen.getByText(/At least 8 characters/i).closest('li')).toHaveClass('text-[#7A2020]');
        expect(screen.getByText(/At least 1 number/i).closest('li')).toHaveClass('text-[#7A2020]');

        fireEvent.change(passwordInput, { target: { value: 'Password1' } });
        expect(screen.getByText(/At least 8 characters/i).closest('li')).toHaveClass('text-[#26634e]');
        expect(screen.getByText(/At least 1 letter/i).closest('li')).toHaveClass('text-[#26634e]');
        expect(screen.getByText(/At least 1 number/i).closest('li')).toHaveClass('text-[#26634e]');
    });

    it('shows live password requirements feedback on Reset Password', () => {
        render(<ResetPassword token="tok-123" email="alex@university.edu" />);

        const passwordInput = screen.getByLabelText(/^new password$/i);
        fireEvent.change(passwordInput, { target: { value: 'weakpass' } });
        expect(screen.getByText(/At least 8 characters/i).closest('li')).toHaveClass('text-[#26634e]');
        expect(screen.getByText(/At least 1 number/i).closest('li')).toHaveClass('text-[#7A2020]');
    });

    it('renders verification link sent status on Verify Email', () => {
        render(<VerifyEmail status="verification-link-sent" />);

        expect(screen.getByRole('status')).toHaveTextContent(/new verification link has been sent/i);
    });
});
