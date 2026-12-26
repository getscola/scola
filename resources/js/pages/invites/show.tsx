import AuthLayout from '@/layouts/auth-layout';
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { AlertCircle, KeyRound } from 'lucide-react';

interface InviteShowProps {
    code: string;
    groupName?: string;
    invitedBy?: string;
    errorState?: 'expired_or_revoked' | 'archived_group' | 'duplicate_join' | null;
}

export default function InviteShow({
    code,
    groupName = 'Capstone Group 4B',
    invitedBy = 'M. Santos',
    errorState = null,
}: InviteShowProps) {
    const { auth } = usePage<SharedData>().props;
    const isSignedIn = Boolean(auth?.user);
    const normalized = code.trim().toUpperCase();

    const resolvedError =
        errorState ??
        (normalized.includes('EXPIRED') || normalized.includes('REVOKED')
            ? 'expired_or_revoked'
            : normalized.includes('ARCHIVED')
              ? 'archived_group'
              : null);

    return (
        <AuthLayout
            title={isSignedIn ? `Join "${groupName}"?` : "You're Invited to Join"}
            description={
                isSignedIn
                    ? `Signed in as ${auth.user.name}. You will join as a Member.`
                    : `${groupName} · Invited by ${invitedBy}`
            }
        >
            <Head title={`Invite ${normalized}`} />

            <div className="flex items-center gap-2 rounded-lg border border-[#BCCCDC] bg-[#F7FAFC] px-3 py-2.5">
                <KeyRound className="size-4 shrink-0 text-[#7899B5]" />
                <span className="font-mono-code text-[12px] font-medium text-[#102A43]">{normalized}</span>
            </div>

            {resolvedError && (
                <div
                    role="alert"
                    className="flex items-start gap-2.5 rounded-lg border border-[#D9B8B8] bg-[#FDF2F2] p-3 text-[12px] text-[#7A2020]"
                >
                    <AlertCircle className="mt-0.5 size-4 shrink-0" />
                    <div>
                        <p className="font-semibold">
                            {resolvedError === 'expired_or_revoked'
                                ? 'Expired or Revoked Invite Code'
                                : resolvedError === 'archived_group'
                                  ? 'Archived Group'
                                  : 'Already a Member'}
                        </p>
                        <p className="mt-0.5">
                            {resolvedError === 'expired_or_revoked'
                                ? 'This invite link has expired or been revoked.'
                                : resolvedError === 'archived_group'
                                  ? 'This group has been archived and is not accepting new members.'
                                  : 'You are already a member of this group.'}
                        </p>
                    </div>
                </div>
            )}

            {isSignedIn ? (
                <div className="flex flex-col gap-2.5">
                    {!resolvedError && (
                        <Link
                            href="/groups/capstone-4b"
                            className="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#0B1F33] sm:min-h-[40px]"
                        >
                            Join Group
                        </Link>
                    )}
                    <Link
                        href="/groups"
                        className="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg border border-[#BCCCDC] bg-white px-4 text-[13px] font-medium text-[#102A43] transition-colors hover:bg-[#E3ECF6]/60 sm:min-h-[40px]"
                    >
                        Go to My Groups
                    </Link>
                </div>
            ) : (
                <div className="flex flex-col gap-2.5">
                    <Link
                        href={route('login')}
                        className="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#0B1F33] sm:min-h-[40px]"
                    >
                        Sign In to Join
                    </Link>
                    <Link
                        href={route('register')}
                        className="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg border border-[#BCCCDC] bg-white px-4 text-[13px] font-medium text-[#102A43] transition-colors hover:bg-[#E3ECF6]/60 sm:min-h-[40px]"
                    >
                        Create Account
                    </Link>
                    <p className="pt-1 text-[11px] leading-relaxed text-[#7899B5]">
                        For student privacy, tasks, files, and member directories stay hidden until you sign in.
                    </p>
                </div>
            )}
        </AuthLayout>
    );
}
