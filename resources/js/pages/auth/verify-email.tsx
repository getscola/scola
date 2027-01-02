import { Head, Link, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler } from 'react';

import AuthLayout from '@/layouts/auth-layout';

export default function VerifyEmail({ status }: { status?: string }) {
    const { post, processing } = useForm({});

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('verification.send'));
    };

    return (
        <AuthLayout
            title="Verify Your Email"
            headerAction={
                <Link
                    href={route('logout')}
                    method="post"
                    as="button"
                    className="inline-flex h-10 cursor-pointer items-center justify-center rounded-lg border border-[#bcccdc] bg-[#f5f8fc] px-4 text-[13px] font-medium text-[#102a43] transition-colors hover:bg-[#ebf1f8]"
                >
                    Sign Out
                </Link>
            }
        >
            <Head title="Verify Your Email" />

            <div className="rounded-lg border border-[#d9e2ec] bg-[#e3ecf6] px-3.5 py-3">
                <p className="text-[13px] leading-[19px] text-[#102a43]">
                    We sent a verification link to your school email. Please verify your email before accessing groups.
                </p>
            </div>

            {status === 'verification-link-sent' && (
                <div role="status" className="rounded-lg border border-[#d9e2ec] bg-[#e2f2eb] px-3 py-2 text-[12px] font-medium text-[#26634e]">
                    A new verification link has been sent to the email address you provided during registration.
                </div>
            )}

            <form onSubmit={submit} className="flex flex-col gap-3">
                <button
                    type="submit"
                    disabled={processing}
                    className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#0B1F33] disabled:opacity-50 sm:min-h-[40px]"
                >
                    {processing && <LoaderCircle className="size-4 animate-spin" />}
                    <span>Resend Verification Email</span>
                </button>

                <Link
                    href={route('logout')}
                    method="post"
                    as="button"
                    className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-lg border border-[#bcccdc] bg-[#f5f8fc] px-4 text-[13px] font-medium text-[#102a43] transition-colors hover:bg-[#ebf1f8] sm:min-h-[40px]"
                >
                    Sign Out
                </Link>
            </form>
        </AuthLayout>
    );
}
