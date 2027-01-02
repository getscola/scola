import { usePage } from '@inertiajs/react';

export interface MessengerSupportLinkProps {
    href?: string;
    showIcon?: boolean;
    className?: string;
    label?: string;
}

const FALLBACK_SUPPORT_URL = 'https://m.me/getscola';

export function resolveSupportUrl(candidate?: string | null): string {
    const trimmed = candidate?.trim();
    if (trimmed && /^https:\/\//i.test(trimmed)) {
        return trimmed;
    }
    return FALLBACK_SUPPORT_URL;
}

export function MessengerSupportLink({
    href,
    showIcon = false,
    className = 'inline-flex items-center gap-1.5 text-[13px] leading-[19px] font-medium text-[#486581] hover:text-[#102A43]',
    label = 'Messenger Support ↗',
}: MessengerSupportLinkProps) {
    const page = usePage();
    const sharedUrl = (page.props as { support_messenger_url?: string | null }).support_messenger_url;
    const envUrl = import.meta.env.VITE_MESSENGER_SUPPORT_URL as string | undefined;
    const url = resolveSupportUrl(href ?? sharedUrl ?? envUrl);

    return (
        <a href={url} target="_blank" rel="noopener noreferrer" className={className}>
            {showIcon && <img src="/assets/support-icon.svg" alt="" className="size-[15px] shrink-0" />}
            <span>{label}</span>
        </a>
    );
}
