import InputError from '@/components/input-error';
import AuthLayout from '@/layouts/auth-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler } from 'react';

export default function ForgotPassword({ status }: { status?: string }) {
    const { data, setData, post, processing, errors } = useForm({
        email: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('password.email'));
    };

    return (
        <AuthLayout title="Forgot Password" description="Enter your school email and we'll send a password reset link.">
            <Head title="Forgot Password" />

            {status && (
                <div className="rounded-lg border border-[#BCCCDC] bg-[#EAF6F0] px-3 py-2 text-[12px] font-medium text-[#1D5B45]">
                    {status}
                </div>
            )}

            <form className="flex flex-col gap-4" onSubmit={submit}>
                <div className="flex flex-col gap-1.5">
                    <label htmlFor="email" className="text-[13px] font-medium leading-[19px] text-[#102A43]">
                        School Email
                    </label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        autoComplete="email"
                        autoFocus
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                        placeholder="student@university.edu"
                        className="h-11 w-full rounded-lg border border-[#BCCCDC] bg-[#F7FAFC] px-3 text-[13px] text-[#102A43] placeholder:text-[#7899B5] focus:border-[#102A43] focus:bg-white focus:outline-none sm:h-10"
                    />
                    <InputError message={errors.email} />
                </div>

                <button
                    type="submit"
                    disabled={processing}
                    className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#0B1F33] disabled:opacity-50 sm:min-h-[40px]"
                >
                    {processing && <LoaderCircle className="size-4 animate-spin" />}
                    <span>Send Reset Link</span>
                </button>

                <p className="text-[12px] font-medium leading-[17px] text-[#486581]">
                    <Link href={route('login')} className="font-semibold text-[#102A43] hover:underline">
                        ← Back to Sign In
                    </Link>
                </p>
            </form>
        </AuthLayout>
    );
}
