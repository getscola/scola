import { ScolaLogo } from '@/components/scola-logo';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, FileQuestion, ShieldAlert } from 'lucide-react';

interface ErrorPageProps {
    status: 403 | 404;
}

const ERROR_COPY: Record<ErrorPageProps['status'], { title: string; heading: string; description: string }> = {
    403: {
        title: 'Access Denied',
        heading: 'Access Denied',
        description: 'You do not have permission to view this page or resource. Contact your Group Leader if you believe you should have access.',
    },
    404: {
        title: 'Page Not Found',
        heading: 'Page Not Found',
        description: 'The page you are looking for does not exist or may have been moved. No private group or task details are shown here.',
    },
};

export default function ErrorPage({ status }: ErrorPageProps) {
    const copy = ERROR_COPY[status] ?? ERROR_COPY[404];
    const Icon = status === 403 ? ShieldAlert : FileQuestion;

    return (
        <>
            <Head title={`${status} — ${copy.title}`} />

            <div className="flex min-h-svh flex-col bg-[#F7FAFC] text-[#102A43]">
                <header className="flex w-full items-center border-b border-[#BCCCDC] bg-white px-4 py-3 sm:px-6 md:px-14 md:py-3.5">
                    <Link href="/" aria-label="Go to Scola Homepage" className="inline-flex items-center">
                        <ScolaLogo />
                    </Link>
                </header>

                <main className="flex flex-1 items-center justify-center px-4 py-12">
                    <section
                        aria-labelledby="error-heading"
                        className="flex w-full max-w-[440px] flex-col items-center gap-4 rounded-xl border border-[#BCCCDC] bg-white p-6 text-center sm:p-8"
                    >
                        <div className="flex size-12 items-center justify-center rounded-xl border border-[#BCCCDC] bg-[#E3ECF6] text-[#102A43]">
                            <Icon className="size-6" aria-hidden="true" />
                        </div>

                        <div className="flex flex-col gap-1.5">
                            <p className="font-mono-code text-[12px] font-semibold tracking-wide text-[#7899B5]">ERROR {status}</p>
                            <h1 id="error-heading" className="text-[22px] font-semibold tracking-tight text-[#102A43]">
                                {copy.heading}
                            </h1>
                            <p className="text-[13px] leading-relaxed text-[#486581]">{copy.description}</p>
                        </div>

                        <div className="flex w-full flex-col gap-2.5 pt-2 sm:flex-row sm:justify-center">
                            <Link
                                href="/dashboard"
                                className="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#0B1F33] sm:min-h-[40px] sm:w-auto"
                            >
                                Go to Dashboard
                            </Link>
                            <Link
                                href="/"
                                className="inline-flex min-h-[44px] w-full items-center justify-center gap-1.5 rounded-lg border border-[#BCCCDC] bg-white px-4 text-[13px] font-medium text-[#102A43] transition-colors hover:bg-[#E3ECF6]/60 sm:min-h-[40px] sm:w-auto"
                            >
                                <ArrowLeft className="size-3.5 text-[#7899B5]" aria-hidden="true" />
                                <span>Back to Home</span>
                            </Link>
                        </div>
                    </section>
                </main>
            </div>
        </>
    );
}
