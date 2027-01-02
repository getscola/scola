import { render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', () => ({
    usePage: () => ({
        url: '/',
        props: {
            support_messenger_url: 'https://m.me/scola-support',
        },
    }),
}));

import { MessengerSupportLink, resolveSupportUrl } from '@/components/messenger-support-link';

describe('MessengerSupportLink (Issue #21)', () => {
    it('renders external HTTPS link opening safely in a new tab using configured URL', () => {
        render(<MessengerSupportLink />);
        const link = screen.getByRole('link', { name: /messenger support/i });

        expect(link.getAttribute('href')).toBe('https://m.me/scola-support');
        expect(link.getAttribute('target')).toBe('_blank');
        expect(link.getAttribute('rel')).toBe('noopener noreferrer');
    });

    it('rejects non-HTTPS URLs and falls back safely', () => {
        expect(resolveSupportUrl('javascript:alert(1)')).toBe('https://m.me/getscola');
        expect(resolveSupportUrl('http://insecure.example')).toBe('https://m.me/getscola');
        expect(resolveSupportUrl('https://m.me/custom-team')).toBe('https://m.me/custom-team');
    });
});
