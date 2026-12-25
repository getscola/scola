import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

function SmokeBadge() {
    return <span>SCOLA Ready</span>;
}

describe('Frontend test harness', () => {
    it('renders a React component in jsdom', () => {
        render(<SmokeBadge />);
        expect(screen.getByText('SCOLA Ready')).toBeInTheDocument();
    });
});
