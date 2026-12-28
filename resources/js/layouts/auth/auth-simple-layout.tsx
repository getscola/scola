import PublicLayout from '@/layouts/public-layout';
import { Link } from '@inertiajs/react';
import { type ReactNode } from 'react';

interface AuthLayoutProps {
    children: ReactNode;
    name?: string;
    title?: string;
    description?: string;
    headerAction?: ReactNode;
}

export default function AuthSimpleLayout({ children, title, description, headerAction }: AuthLayoutProps) {
    return (
        <PublicLayout
            rightActions={
                headerAction ?? (
                    <Link
                        href={route('login')}
                        className="inline-flex h-10 items-center justify-center rounded-lg border border-[#bcccdc] bg-[#f5f8fc] px-4 text-[13px] font-medium text-[#102a43] transition-colors hover:bg-[#ebf1f8]"
                    >
                        Sign In
                    </Link>
                )
            }
        >
            <div className="flex flex-1 items-center justify-center bg-white px-4 py-10">
                <div className="flex w-full max-w-[416px] flex-col gap-4 rounded-xl border border-[#d9e2ec] bg-white p-7 shadow-[0px_4px_12px_-2px_#00000014]">
                    {(title || description) && (
                        <div className="flex flex-col gap-1.5">
                            {title && <h1 className="text-[22px] leading-8 font-bold text-[#102a43]">{title}</h1>}
                            {description && <p className="text-[13px] leading-[19px] text-[#486581]">{description}</p>}
                        </div>
                    )}
                    {children}

                    <div className="border-t border-[#E3ECF6] pt-3 text-center">
                        <Link
                            href={route('home')}
                            className="inline-flex items-center justify-center text-[12px] font-medium text-[#486581] transition-colors hover:text-[#102A43] hover:underline"
                        >
                            Back to Home
                        </Link>
                    </div>
                </div>
            </div>
        </PublicLayout>
    );
}
