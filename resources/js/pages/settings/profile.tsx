import { type BreadcrumbItem, type SharedData } from '@/types';
import { Transition } from '@headlessui/react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Check, LoaderCircle } from 'lucide-react';
import { type FormEventHandler, useState } from 'react';

import InputError from '@/components/input-error';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Profile settings',
        href: '/settings/profile',
    },
];

export function isValidMessengerUrl(raw: string): boolean {
    const trimmed = raw.trim();
    if (!trimmed) return true;

    try {
        const parsed = new URL(trimmed);
        if (parsed.protocol !== 'https:' || parsed.username || parsed.password) {
            return false;
        }
        const host = parsed.hostname.toLowerCase();
        const path = parsed.pathname;

        if (host === 'm.me') return path.replace(/^\/+|\/+$/g, '') !== '';
        if (host === 'messenger.com' || host === 'www.messenger.com') {
            return path.startsWith('/t/') && path.slice(3).replace(/^\/+|\/+$/g, '') !== '';
        }
        if (host === 'facebook.com' || host === 'www.facebook.com') {
            return path.startsWith('/messages/t/') && path.slice(12).replace(/^\/+|\/+$/g, '') !== '';
        }
        return false;
    } catch {
        return false;
    }
}

const MESSENGER_ERROR_MESSAGE = 'Enter a valid HTTPS link from m.me, messenger.com/t/, or facebook.com/messages/t/.';

export default function Profile({ mustVerifyEmail, status }: { mustVerifyEmail: boolean; status?: string }) {
    const { auth } = usePage<SharedData>().props;
    const [clientMessengerError, setClientMessengerError] = useState<string | null>(null);

    const { data, setData, patch, errors, processing, recentlySuccessful } = useForm({
        name: auth.user?.name ?? '',
        email: auth.user?.email ?? '',
        messenger_url: auth.user?.messenger_url ?? '',
    });

    const messengerError = clientMessengerError ?? errors.messenger_url;

    const handleMessengerChange = (value: string) => {
        setData('messenger_url', value);
        if (!value.trim() || isValidMessengerUrl(value)) {
            setClientMessengerError(null);
        } else {
            setClientMessengerError(MESSENGER_ERROR_MESSAGE);
        }
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        if (!isValidMessengerUrl(data.messenger_url)) {
            setClientMessengerError(MESSENGER_ERROR_MESSAGE);
            return;
        }

        patch(route('profile.update'), {
            preserveScroll: true,
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Profile settings" />

            <SettingsLayout>
                <div className="rounded-xl border border-[#BCCCDC] bg-white p-4 sm:p-6">
                    <div className="border-b border-[#E3ECF6] pb-4">
                        <h2 className="text-[16px] font-semibold text-[#102A43]">Personal Information</h2>
                        <p className="mt-1 text-[13px] text-[#486581]">
                            Update your full name and optional personal Messenger link for group coordination.
                        </p>
                    </div>

                    <form onSubmit={submit} className="mt-5 flex flex-col gap-5">
                        <div className="flex flex-col gap-1.5">
                            <label htmlFor="name" className="text-[13px] font-medium text-[#102A43]">
                                Full Name
                            </label>
                            <input
                                id="name"
                                type="text"
                                required
                                autoComplete="name"
                                aria-invalid={Boolean(errors.name)}
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                placeholder="Alex Rivera"
                                className={`h-11 w-full rounded-lg border bg-[#F7FAFC] px-3 text-[13px] text-[#102A43] placeholder:text-[#7899B5] focus:bg-white focus:outline-none sm:h-10 ${
                                    errors.name ? 'border-[#C84B4B] focus:border-[#C84B4B]' : 'border-[#BCCCDC] focus:border-[#102A43]'
                                }`}
                            />
                            <InputError message={errors.name} />
                        </div>

                        <div className="flex flex-col gap-1.5">
                            <label htmlFor="email" className="text-[13px] font-medium text-[#102A43]">
                                School Email (Read-Only)
                            </label>
                            <input
                                id="email"
                                type="email"
                                readOnly
                                autoComplete="username"
                                value={data.email}
                                className="h-11 w-full cursor-not-allowed rounded-lg border border-[#BCCCDC] bg-[#E3ECF6]/60 px-3 text-[13px] text-[#486581] sm:h-10"
                            />
                            <p className="text-[11px] text-[#7899B5]">School email cannot be changed after registration.</p>
                            <InputError message={errors.email} />
                        </div>

                        <div className="flex flex-col gap-1.5">
                            <label htmlFor="messenger_url" className="text-[13px] font-medium text-[#102A43]">
                                Optional Personal Messenger Link
                            </label>
                            <input
                                id="messenger_url"
                                type="url"
                                inputMode="url"
                                aria-invalid={Boolean(messengerError)}
                                value={data.messenger_url}
                                onChange={(e) => handleMessengerChange(e.target.value)}
                                placeholder="https://m.me/alex.rivera"
                                className={`h-11 w-full rounded-lg border bg-[#F7FAFC] px-3 text-[13px] text-[#102A43] placeholder:text-[#7899B5] focus:bg-white focus:outline-none sm:h-10 ${
                                    messengerError ? 'border-[#C84B4B] focus:border-[#C84B4B]' : 'border-[#BCCCDC] focus:border-[#102A43]'
                                }`}
                            />
                            <p className="text-[11px] text-[#7899B5]">
                                Privacy: Visible only to active members of your shared groups. Accepts m.me, messenger.com/t/, or
                                facebook.com/messages/t/.
                            </p>
                            <InputError message={messengerError} />
                        </div>

                        {mustVerifyEmail && auth.user && auth.user.email_verified_at === null && (
                            <div className="rounded-lg border border-[#BCCCDC] bg-[#E3ECF6]/60 px-3.5 py-3 text-[12px] text-[#102A43]">
                                <p>
                                    Your email address is unverified.{' '}
                                    <Link
                                        href={route('verification.send')}
                                        method="post"
                                        as="button"
                                        className="cursor-pointer font-semibold text-[#102A43] underline"
                                    >
                                        Click here to re-send the verification email.
                                    </Link>
                                </p>

                                {status === 'verification-link-sent' && (
                                    <p role="status" className="mt-2 font-medium text-[#26634e]">
                                        A new verification link has been sent to your email address.
                                    </p>
                                )}
                            </div>
                        )}

                        <div className="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center">
                            <button
                                type="submit"
                                disabled={processing || Boolean(clientMessengerError)}
                                className="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-[#102A43] px-5 text-[13px] font-medium text-white transition-colors hover:bg-[#0B1F33] disabled:opacity-50 sm:min-h-[40px] sm:w-auto"
                            >
                                {processing && <LoaderCircle className="size-4 animate-spin" />}
                                <span>Save Profile</span>
                            </button>

                            <Transition
                                show={recentlySuccessful}
                                enter="transition ease-in-out"
                                enterFrom="opacity-0"
                                leave="transition ease-in-out"
                                leaveTo="opacity-0"
                            >
                                <p
                                    role="status"
                                    className="inline-flex items-center gap-1.5 rounded-lg border border-[#B8D8C8] bg-[#E2F2EB] px-3 py-1.5 text-[12px] font-medium text-[#26634e]"
                                >
                                    <Check className="size-3.5" aria-hidden="true" />
                                    <span>Profile saved successfully.</span>
                                </p>
                            </Transition>
                        </div>
                    </form>
                </div>
            </SettingsLayout>
        </AppLayout>
    );
}
