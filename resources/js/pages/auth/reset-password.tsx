import InputError from '@/components/input-error';
import { PasswordRulesChecklist } from '@/components/password-rules-checklist';
import AuthLayout from '@/layouts/auth-layout';
import { Head, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler } from 'react';

interface ResetPasswordProps {
    token: string;
    email: string;
}

type ResetPasswordForm = {
    token: string;
    email: string;
    password: string;
    password_confirmation: string;
};

export default function ResetPassword({ token, email }: ResetPasswordProps) {
    const { data, setData, post, processing, errors, reset } = useForm<ResetPasswordForm>({
        token,
        email,
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('password.store'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <AuthLayout title="Reset Password" description="Choose a strong new password for your Scola account.">
            <Head title="Reset Password" />

            <form className="flex flex-col gap-4" onSubmit={submit}>
                <div className="flex flex-col gap-1.5">
                    <label htmlFor="email" className="text-[13px] leading-[19px] font-medium text-[#102A43]">
                        School Email
                    </label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        autoComplete="email"
                        value={data.email}
                        readOnly
                        className="h-11 w-full rounded-lg border border-[#BCCCDC] bg-[#E3ECF6]/60 px-3 text-[13px] text-[#486581] sm:h-10"
                    />
                    <InputError message={errors.email} />
                </div>

                <div className="flex flex-col gap-1.5">
                    <label htmlFor="password" className="text-[13px] leading-[19px] font-medium text-[#102A43]">
                        New Password
                    </label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        autoComplete="new-password"
                        autoFocus
                        aria-invalid={Boolean(errors.password)}
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                        placeholder="••••••••••"
                        className={`h-11 w-full rounded-lg border bg-[#F7FAFC] px-3 text-[13px] text-[#102A43] placeholder:text-[#7899B5] focus:bg-white focus:outline-none sm:h-10 ${
                            errors.password ? 'border-[#C84B4B] focus:border-[#C84B4B]' : 'border-[#BCCCDC] focus:border-[#102A43]'
                        }`}
                    />
                    <PasswordRulesChecklist password={data.password} />
                    <InputError message={errors.password} />
                </div>

                <div className="flex flex-col gap-1.5">
                    <label htmlFor="password_confirmation" className="text-[13px] leading-[19px] font-medium text-[#102A43]">
                        Confirm Password
                    </label>
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        autoComplete="new-password"
                        aria-invalid={Boolean(errors.password_confirmation)}
                        value={data.password_confirmation}
                        onChange={(e) => setData('password_confirmation', e.target.value)}
                        placeholder="••••••••••"
                        className={`h-11 w-full rounded-lg border bg-[#F7FAFC] px-3 text-[13px] text-[#102A43] placeholder:text-[#7899B5] focus:bg-white focus:outline-none sm:h-10 ${
                            errors.password_confirmation ? 'border-[#C84B4B] focus:border-[#C84B4B]' : 'border-[#BCCCDC] focus:border-[#102A43]'
                        }`}
                    />
                    <InputError message={errors.password_confirmation} />
                </div>

                <button
                    type="submit"
                    disabled={processing}
                    className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#0B1F33] disabled:opacity-50 sm:min-h-[40px]"
                >
                    {processing && <LoaderCircle className="size-4 animate-spin" />}
                    <span>Reset Password</span>
                </button>
            </form>
        </AuthLayout>
    );
}
