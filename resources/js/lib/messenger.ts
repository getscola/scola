export const MESSENGER_URL_ERROR = 'Enter a valid HTTPS link from m.me, messenger.com/t/, or facebook.com/messages/t/.';

export function isValidMessengerUrl(raw: string): boolean {
    const trimmed = raw.trim();
    if (!trimmed) return true;

    return getSafeMessengerUrl(trimmed) !== null;
}

export function getSafeMessengerUrl(raw: string | null | undefined): string | null {
    if (!raw) return null;
    const trimmed = raw.trim();
    if (!trimmed) return null;

    try {
        const parsed = new URL(trimmed);
        if (parsed.protocol !== 'https:' || parsed.username || parsed.password) {
            return null;
        }
        const host = parsed.hostname.toLowerCase();
        const path = parsed.pathname;

        const isAllowed =
            (host === 'm.me' && path.replace(/^\/+|\/+$/g, '') !== '') ||
            ((host === 'messenger.com' || host === 'www.messenger.com') &&
                path.startsWith('/t/') &&
                path.slice(3).replace(/^\/+|\/+$/g, '') !== '') ||
            ((host === 'facebook.com' || host === 'www.facebook.com') &&
                path.startsWith('/messages/t/') &&
                path.slice(12).replace(/^\/+|\/+$/g, '') !== '');

        return isAllowed ? parsed.toString() : null;
    } catch {
        return null;
    }
}
