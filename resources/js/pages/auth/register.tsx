import { Head, Link, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler } from 'react';

import InputError from '@/components/input-error';
import { PasswordRulesChecklist } from '@/components/password-rules-checklist';
import AuthLayout from '@/layouts/auth-layout';

type RegisterForm = {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
};

export default function Register() {
    const { data, setData, post, processing, errors, reset } = useForm<RegisterForm>({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('register'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <AuthLayout title="Create Account">
            <Head title="Create Account" />

            <form className="flex flex-col gap-4" onSubmit={submit}>
                <div className="flex flex-col gap-1.5">
                    <label htmlFor="name" className="text-[13px] leading-[19px] font-medium text-[#102a43]">
                        Full Name
                    </label>
                    <input
                        id="name"
                        type="text"
                        required
                        autoFocus
                        tabIndex={1}
                        autoComplete="name"
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        disabled={processing}
                        placeholder="Alex Rivera"
                        className="h-10 w-full rounded-lg border border-[#d9e2ec] bg-[#ebf1f8] px-3 text-[13px] text-[#102a43] placeholder:text-[#486581] focus:border-[#1e3a5f] focus:bg-white focus:outline-none"
                    />
                    <InputError message={errors.name} />
                </div>

                <div className="flex flex-col gap-1.5">
                    <label htmlFor="email" className="text-[13px] leading-[19px] font-medium text-[#102a43]">
                        School Email
                    </label>
                    <input
                        id="email"
                        type="email"
                        required
                        tabIndex={2}
                        autoComplete="email"
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                        disabled={processing}
                        placeholder="alex.rivera@university.edu"
                        className="h-10 w-full rounded-lg border border-[#d9e2ec] bg-[#ebf1f8] px-3 text-[13px] text-[#102a43] placeholder:text-[#486581] focus:border-[#1e3a5f] focus:bg-white focus:outline-none"
                    />
                    <InputError message={errors.email} />
                </div>

                <div className="flex flex-col gap-1.5">
                    <label htmlFor="password" className="text-[13px] leading-[19px] font-medium text-[#102a43]">
                        Password
                    </label>
                    <input
                        id="password"
                        type="password"
                        required
                        tabIndex={3}
                        autoComplete="new-password"
                        aria-invalid={Boolean(errors.password)}
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                        disabled={processing}
                        placeholder="••••••••••"
                        className={`h-11 w-full rounded-lg border bg-[#ebf1f8] px-3 text-[13px] text-[#102a43] placeholder:text-[#486581] focus:bg-white focus:outline-none sm:h-10 ${
                            errors.password ? 'border-[#C84B4B] focus:border-[#C84B4B]' : 'border-[#d9e2ec] focus:border-[#1e3a5f]'
                        }`}
                    />
                    <PasswordRulesChecklist password={data.password} />
                    <InputError message={errors.password} />
                </div>

                <div className="flex flex-col gap-1.5">
                    <label htmlFor="password_confirmation" className="text-[13px] leading-[19px] font-medium text-[#102a43]">
                        Confirm Password
                    </label>
                    <input
                        id="password_confirmation"
                        type="password"
                        required
                        tabIndex={4}
                        autoComplete="new-password"
                        aria-invalid={Boolean(errors.password_confirmation)}
                        value={data.password_confirmation}
                        onChange={(e) => setData('password_confirmation', e.target.value)}
                        disabled={processing}
                        placeholder="••••••••••"
                        className={`h-11 w-full rounded-lg border bg-[#ebf1f8] px-3 text-[13px] text-[#102a43] placeholder:text-[#486581] focus:bg-white focus:outline-none sm:h-10 ${
                            errors.password_confirmation ? 'border-[#C84B4B] focus:border-[#C84B4B]' : 'border-[#d9e2ec] focus:border-[#1e3a5f]'
                        }`}
                    />
                    <InputError message={errors.password_confirmation} />
                </div>

                <button
                    type="submit"
                    tabIndex={5}
                    disabled={processing}
                    className="inline-flex h-10 w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#0B1F33] disabled:opacity-50"
                >
                    {processing && <LoaderCircle className="size-4 animate-spin" />}
                    <span>Create Account</span>
                </button>

                <p className="text-[12px] leading-[17px] font-medium text-[#486581]">
                    Already have an account?{' '}
                    <Link href={route('login')} tabIndex={6} className="font-semibold text-[#102A43] hover:underline">
                        Sign In
                    </Link>
                </p>
            </form>
        </AuthLayout>
    );
}
