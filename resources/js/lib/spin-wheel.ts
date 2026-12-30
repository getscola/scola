export const WHEEL_SLICE_COLORS = [
    { fill: '#102A43', text: '#FFFFFF' },
    { fill: '#7899B5', text: '#FFFFFF' },
    { fill: '#1E3A5F', text: '#FFFFFF' },
    { fill: '#BCCCDC', text: '#102A43' },
    { fill: '#486581', text: '#FFFFFF' },
    { fill: '#E3ECF6', text: '#102A43' },
] as const;

export const DEFAULT_WHEEL_CHOICES = ['Option A', 'Option B', 'Option C', 'Option D'];

export function normalizeChoice(raw: string): string {
    return raw.trim().replace(/\s+/g, ' ');
}

export function getRandomUnit(): number {
    if (typeof globalThis.crypto !== 'undefined' && typeof globalThis.crypto.getRandomValues === 'function') {
        const buffer = new Uint32Array(1);
        globalThis.crypto.getRandomValues(buffer);
        return buffer[0] / 0x100000000;
    }
    return Math.random();
}

export function pickWheelWinnerIndex(count: number, unitRandom: number = getRandomUnit()): number {
    if (count <= 0) return -1;
    const clamped = Math.min(Math.max(unitRandom, 0), 0.9999999);
    return Math.floor(clamped * count);
}

export function polarToCartesian(cx: number, cy: number, radius: number, angleDeg: number): { x: number; y: number } {
    const rad = ((angleDeg - 90) * Math.PI) / 180;
    return {
        x: cx + radius * Math.cos(rad),
        y: cy + radius * Math.sin(rad),
    };
}

export function buildSlicePath(cx: number, cy: number, radius: number, startAngle: number, endAngle: number): string {
    const start = polarToCartesian(cx, cy, radius, endAngle);
    const end = polarToCartesian(cx, cy, radius, startAngle);
    const largeArc = endAngle - startAngle <= 180 ? 0 : 1;
    return `M ${cx} ${cy} L ${start.x.toFixed(2)} ${start.y.toFixed(2)} A ${radius} ${radius} 0 ${largeArc} 0 ${end.x.toFixed(2)} ${end.y.toFixed(2)} Z`;
}
