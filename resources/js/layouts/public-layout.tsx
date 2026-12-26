import { ScolaLogo } from '@/components/scola-logo';
import { Link, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { type ReactNode } from 'react';

interface PublicLayoutProps {
    children: ReactNode;
    rightActions?: ReactNode;
    showSupportIcon?: boolean;
}

export default function PublicLayout({
    children,
    rightActions,
    showSupportIcon = false,
}: PublicLayoutProps) {
    const isHome = usePage().url === '/';

    return (
        <div className="flex min-h-svh flex-col bg-[#FFFFFF] text-[#102A43]">
            <header className="sticky top-0 z-30 flex w-full items-center justify-between border-b border-[#BCCCDC] bg-white px-4 py-3 sm:px-6 md:px-14 md:py-3.5">
                <div className="flex items-center gap-4 md:gap-7">
                    <Link href={route('home')} aria-label="Go to Scola Homepage">
                        <ScolaLogo />
                    </Link>

                    <nav aria-label="Public navigation" className="flex items-center gap-4 md:gap-6">
                        {!isHome && (
                            <Link
                                href={route('home')}
                                className="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg border border-[#BCCCDC] bg-[#F7FAFC] px-3 text-[12px] font-medium text-[#102A43] transition-colors hover:bg-[#E3ECF6]"
                            >
                                <ArrowLeft className="size-3.5 text-[#7899B5]" />
                                <span>Home</span>
                            </Link>
                        )}
                        <a
                            href="#support"
                            onClick={(e) => e.preventDefault()}
                            className="hidden items-center gap-1.5 text-[13px] font-medium leading-[19px] text-[#486581] hover:text-[#102A43] sm:inline-flex"
                        >
                            {showSupportIcon && (
                                <img src="/assets/support-icon.svg" alt="" className="size-[15px] shrink-0" />
                            )}
                            <span>Messenger Support ↗</span>
                        </a>
                    </nav>
                </div>
                <div className="flex items-center gap-2.5">{rightActions}</div>
            </header>

            <main className="flex flex-1 flex-col">{children}</main>
        </div>
    );
}
