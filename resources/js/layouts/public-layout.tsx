import { ScolaLogo } from '@/components/scola-logo';
import { Link, usePage } from '@inertiajs/react';
import { type ReactNode } from 'react';

interface PublicLayoutProps {
    children: ReactNode;
    rightActions?: ReactNode;
    showSupportIcon?: boolean;
}

export default function PublicLayout({ children, rightActions, showSupportIcon = false }: PublicLayoutProps) {
    const isHome = usePage().url === '/';

    return (
        <div className="flex min-h-svh flex-col bg-[#FFFFFF] text-[#102A43]">
            <header className="sticky top-0 z-30 flex w-full items-center justify-between border-b border-[#BCCCDC] bg-white px-4 py-3 sm:px-6 md:px-14 md:py-3.5">
                <div className="flex items-center gap-4 md:gap-7">
                    <Link
                        href={route('home')}
                        title="Back to Scola Homepage"
                        aria-label="Go to Scola Homepage"
                        className="inline-flex items-center rounded-md transition-opacity hover:opacity-80"
                    >
                        <ScolaLogo />
                    </Link>

                    <nav aria-label="Public navigation" className="flex items-center gap-4 md:gap-6">
                        <a
                            href="#support"
                            onClick={(e) => e.preventDefault()}
                            className="hidden items-center gap-1.5 text-[13px] leading-[19px] font-medium text-[#486581] hover:text-[#102A43] sm:inline-flex"
                        >
                            {showSupportIcon && <img src="/assets/support-icon.svg" alt="" className="size-[15px] shrink-0" />}
                            <span>Messenger Support ↗</span>
                        </a>
                    </nav>
                </div>
                <div className="flex items-center gap-2.5">{rightActions}</div>
            </header>

            <main className="flex flex-1 flex-col">{children}</main>

            {!isHome && (
                <footer className="flex items-center justify-center px-4 pt-2 pb-8">
                    <Link
                        href={route('home')}
                        className="text-[12px] font-medium text-[#486581] transition-colors hover:text-[#102A43] hover:underline"
                    >
                        ← Back to Scola Home
                    </Link>
                </footer>
            )}
        </div>
    );
}
