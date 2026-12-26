import { Head, Link, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler } from 'react';

import InputError from '@/components/input-error';
import { Checkbox } from '@/components/ui/checkbox';
import AuthLayout from '@/layouts/auth-layout';

type LoginForm = {
    email: string;
    password: string;
    remember: boolean;
};

interface LoginProps {
    status?: string;
    canResetPassword: boolean;
}

export default function Login({ status, canResetPassword }: LoginProps) {
    const { data, setData, post, processing, errors, reset } = useForm<LoginForm>({
        email: '',
        password: '',
        remember: false,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('login'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <AuthLayout
            title="Sign In"
            description="Access your SCOLA academic workspace"
            headerAction={
                <Link
                    href={route('register')}
                    className="inline-flex h-10 items-center justify-center rounded-lg border border-[#bcccdc] bg-[#f5f8fc] px-4 text-[13px] font-medium text-[#102a43] transition-colors hover:bg-[#ebf1f8]"
                >
                    Register
                </Link>
            }
        >
            <Head title="Sign In" />

            {status && (
                <div className="rounded-lg border border-[#d9e2ec] bg-[#e2f2eb] px-3 py-2 text-[12px] font-medium text-[#26634e]">
                    {status}
                </div>
            )}

            <form className="flex flex-col gap-4" onSubmit={submit}>
                <div className="flex flex-col gap-1.5">
                    <label htmlFor="email" className="text-[13px] font-medium leading-[19px] text-[#102a43]">
                        School Email
                    </label>
                    <input
                        id="email"
                        type="email"
                        required
                        autoFocus
                        tabIndex={1}
                        autoComplete="email"
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                        placeholder="student@university.edu"
                        className="h-10 w-full rounded-lg border border-[#d9e2ec] bg-[#ebf1f8] px-3 text-[13px] text-[#102a43] placeholder:text-[#486581] focus:border-[#1e3a5f] focus:bg-white focus:outline-none"
                    />
                    <InputError message={errors.email} />
                </div>

                <div className="flex flex-col gap-1.5">
                    <label htmlFor="password" className="text-[13px] font-medium leading-[19px] text-[#102a43]">
                        Password
                    </label>
                    <input
                        id="password"
                        type="password"
                        required
                        tabIndex={2}
                        autoComplete="current-password"
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                        placeholder="••••••••••"
                        className="h-10 w-full rounded-lg border border-[#d9e2ec] bg-[#ebf1f8] px-3 text-[13px] text-[#102a43] placeholder:text-[#486581] focus:border-[#1e3a5f] focus:bg-white focus:outline-none"
                    />
                    <InputError message={errors.password} />
                </div>

                <div className="flex items-center justify-between text-[13px] leading-[19px]">
                    <label htmlFor="remember" className="inline-flex cursor-pointer items-center gap-2 text-[#102a43]">
                        <Checkbox
                            id="remember"
                            name="remember"
                            tabIndex={3}
                            checked={data.remember}
                            onCheckedChange={(checked) => setData('remember', Boolean(checked))}
                        />
                        <span>Remember Me</span>
                    </label>
                    {canResetPassword && (
                        <Link
                            href={route('password.request')}
                            tabIndex={5}
                            className="font-semibold text-[#102A43] hover:underline"
                        >
                            Forgot Password?
                        </Link>
                    )}
                </div>

                <button
                    type="submit"
                    tabIndex={4}
                    disabled={processing}
                    className="inline-flex h-10 w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-[#102A43] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#0B1F33] disabled:opacity-50"
                >
                    {processing && <LoaderCircle className="size-4 animate-spin" />}
                    <span>Sign In</span>
                </button>

                <div className="flex items-center gap-3">
                    <div className="h-px flex-1 bg-[#d9e2ec]" />
                    <span className="text-[12px] font-medium text-[#627d98]">or</span>
                    <div className="h-px flex-1 bg-[#d9e2ec]" />
                </div>

                <a
                    href={route('auth.google.redirect')}
                    className="inline-flex h-10 w-full items-center justify-center gap-2.5 rounded-lg border border-[#d9e2ec] bg-white px-4 text-[13px] font-medium text-[#102a43] transition-colors hover:bg-[#ebf1f8]"
                >
                    <img src="/assets/google-icon.svg" alt="" className="size-[18px]" />
                    <span>Continue with Google</span>
                </a>

                <p className="text-[12px] font-medium leading-[17px] text-[#486581]">
                    Don&apos;t have an account?{' '}
                    <Link href={route('register')} tabIndex={6} className="font-semibold text-[#102A43] hover:underline">
                        Register
                    </Link>
                </p>
            </form>
        </AuthLayout>
    );
}
