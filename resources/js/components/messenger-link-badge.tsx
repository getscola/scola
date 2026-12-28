import { getSafeMessengerUrl } from '@/lib/messenger';
import { ExternalLink } from 'lucide-react';

interface MessengerLinkBadgeProps {
    url: string | null | undefined;
    name?: string;
    compact?: boolean;
}

export function MessengerLinkBadge({ url, name, compact = false }: MessengerLinkBadgeProps) {
    const safeUrl = getSafeMessengerUrl(url);

    if (!safeUrl) {
        return <span className="text-[12px] text-[#7899B5]">No link</span>;
    }

    return (
        <a
            href={safeUrl}
            target="_blank"
            rel="noopener noreferrer"
            aria-label={name ? `Open ${name}'s Messenger link in a new tab` : 'Open Messenger link in a new tab'}
            className={`inline-flex items-center gap-1 rounded-lg border border-[#BCCCDC] bg-white font-medium text-[#102A43] transition-colors hover:bg-[#E3ECF6] ${
                compact ? 'px-2.5 py-1 text-[12px]' : 'min-h-[36px] px-3 text-[12px]'
            }`}
        >
            <span>Messenger</span>
            <ExternalLink className={compact ? 'size-3' : 'size-3.5'} aria-hidden="true" />
        </a>
    );
}
