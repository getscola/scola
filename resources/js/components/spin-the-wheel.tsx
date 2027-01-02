import { buildSlicePath, DEFAULT_WHEEL_CHOICES, normalizeChoice, pickWheelWinnerIndex, polarToCartesian, WHEEL_SLICE_COLORS } from '@/lib/spin-wheel';
import { AlertCircle, Info, Plus, RotateCcw, Sparkles, X } from 'lucide-react';
import { type FormEvent, useEffect, useRef, useState } from 'react';

interface SpinTheWheelProps {
    initialChoices?: string[];
    spinDurationMs?: number;
}

export function SpinTheWheel({ initialChoices = DEFAULT_WHEEL_CHOICES, spinDurationMs = 2400 }: SpinTheWheelProps) {
    const [choices, setChoices] = useState<string[]>(initialChoices);
    const [newChoice, setNewChoice] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [rotation, setRotation] = useState(0);
    const [isSpinning, setIsSpinning] = useState(false);
    const [winner, setWinner] = useState<string | null>(null);
    const timerRef = useRef<ReturnType<typeof setTimeout> | null>(null);

    useEffect(() => {
        return () => {
            if (timerRef.current) clearTimeout(timerRef.current);
        };
    }, []);

    const handleAddChoice = (e: FormEvent) => {
        e.preventDefault();
        const cleaned = normalizeChoice(newChoice);
        if (!cleaned) {
            setError('Enter a choice before adding it to the wheel.');
            return;
        }
        if (choices.some((c) => c.toLowerCase() === cleaned.toLowerCase())) {
            setError(`"${cleaned}" is already on the wheel.`);
            return;
        }
        setChoices((prev) => [...prev, cleaned]);
        setNewChoice('');
        setError(null);
    };

    const handleRemoveChoice = (index: number) => {
        if (isSpinning) return;
        setChoices((prev) => prev.filter((_, i) => i !== index));
        setWinner(null);
        setError(null);
    };

    const handleReset = () => {
        if (timerRef.current) clearTimeout(timerRef.current);
        setChoices(initialChoices);
        setNewChoice('');
        setError(null);
        setIsSpinning(false);
        setWinner(null);
        setRotation(0);
    };

    const handleSpin = () => {
        if (isSpinning) return;
        if (choices.length < 2) {
            setError('Add at least 2 choices before spinning the wheel.');
            return;
        }

        setError(null);
        setWinner(null);
        setIsSpinning(true);

        const winnerIndex = pickWheelWinnerIndex(choices.length);
        const sliceAngle = 360 / choices.length;
        const targetCenter = winnerIndex * sliceAngle + sliceAngle / 2;
        const spins = 5 * 360;
        const nextRotation = rotation + spins + ((360 - targetCenter - (rotation % 360) + 360) % 360);
        setRotation(nextRotation);

        const selectedLabel = choices[winnerIndex];
        if (spinDurationMs <= 0) {
            setIsSpinning(false);
            setWinner(selectedLabel);
            return;
        }

        timerRef.current = setTimeout(() => {
            setIsSpinning(false);
            setWinner(selectedLabel);
        }, spinDurationMs);
    };

    const sliceAngle = choices.length > 0 ? 360 / choices.length : 360;

    return (
        <div className="flex flex-col gap-5">
            {/* Strictly client-side casual notice */}
            <div className="flex items-start gap-2.5 rounded-xl border border-[#BCCCDC] bg-[#E3ECF6]/60 px-4 py-3 text-[12px] text-[#102A43]">
                <Info className="mt-0.5 size-4 shrink-0 text-[#486581]" aria-hidden="true" />
                <p>
                    <strong>Casual Tiebreaker Only:</strong> Spins run entirely in your browser and are never saved. This tool does not modify formal
                    group polls or leader election records.
                </p>
            </div>

            <div className="grid grid-cols-1 items-start gap-5 lg:grid-cols-12 lg:gap-6">
                {/* Wheel Card */}
                <section className="flex flex-col items-center gap-5 rounded-xl border border-[#BCCCDC] bg-white p-5 sm:p-6 lg:col-span-7">
                    <div className="relative flex items-center justify-center">
                        {/* Top Pointer */}
                        <div
                            aria-hidden="true"
                            className="absolute -top-2 z-10 h-0 w-0 border-x-[10px] border-t-[16px] border-x-transparent border-t-[#102A43]"
                        />

                        <svg
                            viewBox="0 0 280 280"
                            className="size-[250px] sm:size-[280px]"
                            role="img"
                            aria-label={`Decision wheel with ${choices.length} choices`}
                        >
                            <g
                                style={{
                                    transform: `rotate(${rotation}deg)`,
                                    transformOrigin: '140px 140px',
                                    transition: isSpinning ? `transform ${spinDurationMs}ms cubic-bezier(0.17, 0.67, 0.12, 0.99)` : 'none',
                                }}
                            >
                                {choices.length === 0 ? (
                                    <circle cx="140" cy="140" r="128" fill="#E3ECF6" stroke="#BCCCDC" strokeWidth="2" />
                                ) : choices.length === 1 ? (
                                    <>
                                        <circle cx="140" cy="140" r="128" fill="#102A43" stroke="#FFFFFF" strokeWidth="2" />
                                        <text
                                            x="140"
                                            y="140"
                                            textAnchor="middle"
                                            dominantBaseline="middle"
                                            fill="#FFFFFF"
                                            fontSize="13"
                                            fontWeight="600"
                                        >
                                            {choices[0].slice(0, 18)}
                                        </text>
                                    </>
                                ) : (
                                    choices.map((label, idx) => {
                                        const startAngle = idx * sliceAngle;
                                        const endAngle = startAngle + sliceAngle;
                                        const midAngle = startAngle + sliceAngle / 2;
                                        const palette = WHEEL_SLICE_COLORS[idx % WHEEL_SLICE_COLORS.length];
                                        const textPos = polarToCartesian(140, 140, 82, midAngle);
                                        const shortLabel = label.length > 14 ? `${label.slice(0, 12)}…` : label;

                                        return (
                                            <g key={`${label}-${idx}`}>
                                                <path
                                                    d={buildSlicePath(140, 140, 128, startAngle, endAngle)}
                                                    fill={palette.fill}
                                                    stroke="#FFFFFF"
                                                    strokeWidth="2"
                                                />
                                                <text
                                                    x={textPos.x}
                                                    y={textPos.y}
                                                    textAnchor="middle"
                                                    dominantBaseline="middle"
                                                    fill={palette.text}
                                                    fontSize={choices.length > 8 ? '9' : '11'}
                                                    fontWeight="600"
                                                    transform={`rotate(${midAngle - 90}, ${textPos.x}, ${textPos.y})`}
                                                >
                                                    {shortLabel}
                                                </text>
                                            </g>
                                        );
                                    })
                                )}
                            </g>
                            <circle cx="140" cy="140" r="14" fill="#FFFFFF" stroke="#102A43" strokeWidth="3" />
                        </svg>
                    </div>

                    {winner && (
                        <div
                            role="status"
                            className="flex w-full items-center justify-center gap-2 rounded-xl border border-[#B8D8C8] bg-[#E2F2EB] px-4 py-3 text-center text-[14px] font-semibold text-[#26634E]"
                        >
                            <Sparkles className="size-4 shrink-0" aria-hidden="true" />
                            <span>Selected: {winner}</span>
                        </div>
                    )}

                    <div className="flex w-full flex-col gap-2.5 sm:flex-row sm:justify-center">
                        <button
                            type="button"
                            onClick={handleSpin}
                            disabled={isSpinning}
                            className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg bg-[#102A43] px-6 text-[13px] font-medium text-white transition-colors hover:bg-[#0B1F33] disabled:opacity-50 sm:w-auto"
                        >
                            {isSpinning ? 'Spinning…' : 'Spin the Wheel'}
                        </button>
                        <button
                            type="button"
                            onClick={handleReset}
                            className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-[#BCCCDC] bg-white px-4 text-[13px] font-medium text-[#102A43] hover:bg-[#E3ECF6]/60 sm:w-auto"
                        >
                            <RotateCcw className="size-4 text-[#7899B5]" aria-hidden="true" />
                            <span>Reset</span>
                        </button>
                    </div>
                </section>

                {/* Choices Card */}
                <section className="flex flex-col gap-4 rounded-xl border border-[#BCCCDC] bg-white p-4 sm:p-5 lg:col-span-5">
                    <div className="border-b border-[#E3ECF6] pb-3">
                        <h2 className="text-[15px] font-semibold text-[#102A43]">Choices ({choices.length})</h2>
                        <p className="text-[12px] text-[#7899B5]">Add at least 2 options to spin</p>
                    </div>

                    <form onSubmit={handleAddChoice} className="flex flex-col gap-2 sm:flex-row">
                        <input
                            type="text"
                            aria-label="New choice"
                            value={newChoice}
                            onChange={(e) => {
                                setNewChoice(e.target.value);
                                setError(null);
                            }}
                            placeholder="e.g. Option E"
                            className="h-11 flex-1 rounded-lg border border-[#BCCCDC] bg-[#F7FAFC] px-3 text-[13px] text-[#102A43] placeholder:text-[#7899B5] focus:border-[#102A43] focus:bg-white focus:outline-none sm:h-10"
                        />
                        <button
                            type="submit"
                            className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white hover:bg-[#0B1F33] sm:min-h-[40px] sm:w-auto"
                        >
                            <Plus className="size-4" aria-hidden="true" />
                            <span>Add</span>
                        </button>
                    </form>

                    {error && (
                        <div
                            role="alert"
                            className="flex items-start gap-2 rounded-lg border border-[#D9B8B8] bg-[#FDF2F2] px-3 py-2 text-[12px] font-medium text-[#7A2020]"
                        >
                            <AlertCircle className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                            <span>{error}</span>
                        </div>
                    )}

                    {choices.length === 0 ? (
                        <p className="rounded-lg border border-dashed border-[#BCCCDC] bg-[#F7FAFC] px-3 py-6 text-center text-[12px] text-[#7899B5]">
                            No choices added yet
                        </p>
                    ) : (
                        <ul className="flex flex-col gap-2">
                            {choices.map((choice, idx) => (
                                <li
                                    key={`${choice}-${idx}`}
                                    className="flex items-center justify-between gap-2 rounded-lg border border-[#E3ECF6] bg-[#F7FAFC] px-3 py-2"
                                >
                                    <div className="flex min-w-0 items-center gap-2">
                                        <span
                                            aria-hidden="true"
                                            className="size-3 shrink-0 rounded-full border border-white"
                                            style={{ backgroundColor: WHEEL_SLICE_COLORS[idx % WHEEL_SLICE_COLORS.length].fill }}
                                        />
                                        <span className="truncate text-[13px] font-medium text-[#102A43]">{choice}</span>
                                    </div>
                                    <button
                                        type="button"
                                        aria-label={`Remove ${choice}`}
                                        onClick={() => handleRemoveChoice(idx)}
                                        disabled={isSpinning}
                                        className="inline-flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-md text-[#486581] hover:bg-[#FDF2F2] hover:text-[#9B2C2C] disabled:opacity-40"
                                    >
                                        <X className="size-4" />
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </div>
    );
}
