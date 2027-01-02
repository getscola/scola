import { SpinTheWheel } from '@/components/spin-the-wheel';
import { pickWheelWinnerIndex } from '@/lib/spin-wheel';
import { fireEvent, render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

describe('SCOLA Issue #26 Spin-the-Wheel Casual Tiebreaker', () => {
    it('picks a deterministic index in bounds from a unit random number', () => {
        expect(pickWheelWinnerIndex(0, 0.5)).toBe(-1);
        expect(pickWheelWinnerIndex(4, 0)).toBe(0);
        expect(pickWheelWinnerIndex(4, 0.5)).toBe(2);
        expect(pickWheelWinnerIndex(4, 0.9999)).toBe(3);
    });

    it('adds and removes custom choices and enforces at least 2 choices before spinning', () => {
        render(<SpinTheWheel initialChoices={['Pizza']} spinDurationMs={0} />);

        // Cannot spin with only 1 choice
        fireEvent.click(screen.getByRole('button', { name: /spin the wheel/i }));
        expect(screen.getByRole('alert')).toHaveTextContent(/at least 2 choices/i);

        // Reject duplicate
        const input = screen.getByLabelText(/new choice/i);
        fireEvent.change(input, { target: { value: 'pizza' } });
        fireEvent.click(screen.getByRole('button', { name: /^add$/i }));
        expect(screen.getByRole('alert')).toHaveTextContent(/already on the wheel/i);

        // Add second choice and spin
        fireEvent.change(input, { target: { value: 'Ramen' } });
        fireEvent.click(screen.getByRole('button', { name: /^add$/i }));
        expect(screen.getAllByText('Ramen').length).toBeGreaterThan(0);

        fireEvent.click(screen.getByRole('button', { name: /spin the wheel/i }));
        expect(screen.getByRole('status')).toHaveTextContent(/Selected:\s*(Pizza|Ramen)/i);

        // Remove choice
        fireEvent.click(screen.getByRole('button', { name: /remove ramen/i }));
        expect(screen.queryByText('Ramen')).not.toBeInTheDocument();
    });

    it('clearly discloses that spins are client-side only and never alter polls or elections', () => {
        render(<SpinTheWheel spinDurationMs={0} />);
        expect(screen.getByText(/Casual Tiebreaker Only/i)).toBeInTheDocument();
        expect(screen.getByText(/does not modify formal group polls or leader election records/i)).toBeInTheDocument();
    });
});
