import PublicLayout from '@/layouts/public-layout';
import { type SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';

export default function Welcome() {
    const { auth } = usePage<SharedData>().props;
    const [inviteCode, setInviteCode] = useState('');
    const [inviteNotice, setInviteNotice] = useState('');

    const handleViewInvite = (e: FormEvent) => {
        e.preventDefault();
        const code = inviteCode.trim() || 'SCOLA-8F2K-991A';
        setInviteNotice('');
        router.visit(`/invites/${encodeURIComponent(code)}`);
    };

    const features = [
        {
            title: 'Task Privacy',
            icon: '/assets/privacy-icon.svg',
            description:
                'No peer task counts or progress bars in shared views. Members see only their own tasks or explicitly permitted role boards.',
        },
        {
            title: 'Review Flow',
            icon: '/assets/review-icon.svg',
            description:
                'Structured To Do → In Progress → For Review → Completed workflow with versioned file batches and written reopen reasons.',
        },
        {
            title: 'Fair Decisions',
            icon: '/assets/decisions-icon.svg',
            description:
                'Secret-ballot group polls and willing-candidate leader elections with hidden live tallies until voting closes.',
        },
    ];

    return (
        <>
            <Head title="Scola — Academic Group Work, Structured & Private" />

            <PublicLayout
                showSupportIcon
                rightActions={
                    auth.user ? (
                        <Link
                            href={route('dashboard')}
                            className="inline-flex h-10 items-center justify-center rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#0B1F33]"
                        >
                            Dashboard
                        </Link>
                    ) : (
                        <>
                            <Link
                                href={route('login')}
                                className="inline-flex h-10 items-center justify-center rounded-lg border border-[#bcccdc] bg-[#f5f8fc] px-4 text-[13px] font-medium text-[#102a43] transition-colors hover:bg-[#ebf1f8]"
                            >
                                Sign In
                            </Link>
                            <Link
                                href={route('register')}
                                className="inline-flex h-10 items-center justify-center rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#0B1F33]"
                            >
                                Get Started
                            </Link>
                        </>
                    )
                }
            >
                <section className="flex flex-col items-center gap-6 bg-white px-6 pb-14 pt-14 text-center md:px-18 md:pt-16">
                    <h1 className="max-w-[760px] text-[32px] font-bold leading-[1.18] tracking-[-0.02em] text-[#102a43] md:text-[46px]">
                        Academic Group Work,
                        <br />
                        Structured &amp; Private
                    </h1>

                    <p className="max-w-[620px] text-[15px] leading-[26px] text-[#486581] md:text-[17px]">
                        Coordinate tasks, structured reviews, and fair peer decisions without exposing personal task counts.
                    </p>

                    <div className="flex flex-wrap items-center justify-center gap-3">
                        <Link
                            href={auth.user ? route('dashboard') : route('register')}
                            className="inline-flex h-10 items-center justify-center rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white shadow-[0px_4px_6px_#00000014] transition-colors hover:bg-[#0B1F33]"
                        >
                            Get Started →
                        </Link>
                        <Link
                            href={route('login')}
                            className="inline-flex h-10 items-center justify-center rounded-lg border border-[#bcccdc] bg-[#f5f8fc] px-4 text-[13px] font-medium text-[#102a43] transition-colors hover:bg-[#ebf1f8]"
                        >
                            Sign In
                        </Link>
                        <a
                            href="#support"
                            onClick={(e) => e.preventDefault()}
                            className="inline-flex h-10 items-center justify-center rounded-lg border border-[#bcccdc] bg-[#f5f8fc] px-4 text-[13px] font-medium text-[#102a43] transition-colors hover:bg-[#ebf1f8]"
                        >
                            Messenger Support ↗
                        </a>
                    </div>

                    <form
                        onSubmit={handleViewInvite}
                        className="flex w-full max-w-[560px] flex-col items-stretch gap-3 rounded-xl border border-[#d9e2ec] bg-white p-2.5 shadow-[0px_4px_12px_-2px_#00000014] sm:flex-row sm:items-center md:pl-4.5"
                    >
                        <div className="flex shrink-0 items-center gap-2">
                            <img src="/assets/invite-key-icon.svg" alt="" className="size-4" />
                            <span className="text-[13px] font-semibold leading-[19px] text-[#102a43]">
                                Have an invite code?
                            </span>
                        </div>
                        <input
                            type="text"
                            value={inviteCode}
                            onChange={(e) => setInviteCode(e.target.value)}
                            placeholder="e.g. SCOLA-8F2K-991A"
                            className="font-mono-code h-[38px] flex-1 rounded-lg border border-[#d9e2ec] bg-[#ebf1f8] px-3 text-[12px] text-[#102a43] placeholder:text-[#486581] focus:border-[#1e3a5f] focus:bg-white focus:outline-none"
                        />
                        <button
                            type="submit"
                            className="inline-flex h-10 cursor-pointer items-center justify-center rounded-lg bg-[#ebf1f8] px-4 text-[13px] font-medium text-[#102a43] transition-colors hover:bg-[#dce6f2]"
                        >
                            View Invite
                        </button>
                    </form>

                    {inviteNotice && (
                        <p className="rounded-lg border border-[#d9e2ec] bg-[#e3ecf6] px-3.5 py-2 text-[12px] font-medium text-[#1e3a5f]">
                            {inviteNotice}{' '}
                            <Link href={route('login')} className="ml-1 font-semibold underline">
                                Sign in to join →
                            </Link>
                        </p>
                    )}
                </section>

                <section className="flex-1 bg-white px-6 pb-14 pt-3 md:px-14">
                    <div className="grid grid-cols-1 gap-5 md:grid-cols-3">
                        {features.map((feature) => (
                            <div
                                key={feature.title}
                                className="flex flex-col gap-3.5 rounded-[14px] border border-[#d9e2ec] bg-white p-6 shadow-[0px_4px_12px_-2px_#00000014]"
                            >
                                <div className="flex size-10 items-center justify-center rounded-[10px] bg-[#e3ecf6]">
                                    <img src={feature.icon} alt="" className="size-5" />
                                </div>
                                <div className="flex flex-col gap-1.5">
                                    <h2 className="text-[17px] font-semibold leading-[25px] text-[#102a43]">
                                        {feature.title}
                                    </h2>
                                    <p className="text-[13px] leading-5 text-[#486581]">
                                        {feature.description}
                                    </p>
                                </div>
                            </div>
                        ))}
                    </div>
                </section>

                <footer className="flex flex-col items-center justify-between gap-3 border-t border-[#d9e2ec] bg-white px-6 py-5 text-[12px] text-[#486581] sm:flex-row md:px-14">
                    <p>© 2026 Scola · Student Collaboration &amp; Learning Application</p>
                    <div className="flex items-center gap-3 font-medium">
                        <a href="#support" onClick={(e) => e.preventDefault()} className="hover:text-[#102a43]">
                            Messenger Support ↗
                        </a>
                        <span>·</span>
                        <Link href={route('login')} className="hover:text-[#102a43]">
                            Sign In
                        </Link>
                        <span>·</span>
                        <Link href={route('register')} className="hover:text-[#102a43]">
                            Get Started
                        </Link>
                    </div>
                </footer>
            </PublicLayout>
        </>
    );
}
