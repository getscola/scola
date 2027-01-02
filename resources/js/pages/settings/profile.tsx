import { type BreadcrumbItem, type SharedData } from '@/types';
import { Transition } from '@headlessui/react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { X } from 'lucide-react';
import { type FormEventHandler, useState } from 'react';

import HeadingSmall from '@/components/heading-small';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { isValidMessengerUrl, MESSENGER_URL_ERROR } from '@/lib/messenger';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Profile settings',
        href: '/settings/profile',
    },
];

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
        setClientMessengerError(isValidMessengerUrl(value) ? null : MESSENGER_URL_ERROR);
    };

    const handleClearMessenger = () => {
        setData('messenger_url', '');
        setClientMessengerError(null);
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        if (!isValidMessengerUrl(data.messenger_url)) {
            setClientMessengerError(MESSENGER_URL_ERROR);
            return;
        }

        patch(route('profile.update'));
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Profile settings" />

            <SettingsLayout>
                <div className="space-y-6">
                    <HeadingSmall title="Profile information" description="Update your name, email address, and optional personal Messenger link" />

                    <form onSubmit={submit} className="space-y-6">
                        <div className="grid gap-2">
                            <Label htmlFor="name">Name</Label>

                            <Input
                                id="name"
                                className="mt-1 block w-full"
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                required
                                autoComplete="name"
                                placeholder="Full name"
                            />

                            <InputError className="mt-2" message={errors.name} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="email">Email address</Label>

                            <Input
                                id="email"
                                type="email"
                                className="mt-1 block w-full"
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                required
                                autoComplete="username"
                                placeholder="Email address"
                            />

                            <InputError className="mt-2" message={errors.email} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="messenger_url">Optional personal Messenger link</Label>

                            <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                                <Input
                                    id="messenger_url"
                                    type="url"
                                    inputMode="url"
                                    aria-invalid={Boolean(messengerError)}
                                    className="block w-full"
                                    value={data.messenger_url}
                                    onChange={(e) => handleMessengerChange(e.target.value)}
                                    placeholder="https://m.me/your.username"
                                />
                                {data.messenger_url && (
                                    <button
                                        type="button"
                                        onClick={handleClearMessenger}
                                        className="inline-flex min-h-[40px] shrink-0 cursor-pointer items-center justify-center gap-1 rounded-lg border border-[#BCCCDC] bg-white px-3 text-[12px] font-medium text-[#486581] hover:bg-[#E3ECF6] hover:text-[#102A43]"
                                    >
                                        <X className="size-3.5" aria-hidden="true" />
                                        <span>Clear</span>
                                    </button>
                                )}
                            </div>
                            <p className="text-[12px] text-[#7899B5]">
                                Visible only to active members of your shared groups. Leave blank to clear your link.
                            </p>

                            <InputError message={messengerError} />
                        </div>

                        {mustVerifyEmail && auth.user && auth.user.email_verified_at === null && (
                            <div>
                                <p className="mt-2 text-sm text-neutral-800">
                                    Your email address is unverified.
                                    <Link
                                        href={route('verification.send')}
                                        method="post"
                                        as="button"
                                        className="rounded-md text-sm text-neutral-600 underline hover:text-neutral-900 focus:ring-2 focus:ring-offset-2 focus:outline-hidden"
                                    >
                                        Click here to re-send the verification email.
                                    </Link>
                                </p>

                                {status === 'verification-link-sent' && (
                                    <div className="mt-2 text-sm font-medium text-green-600">
                                        A new verification link has been sent to your email address.
                                    </div>
                                )}
                            </div>
                        )}

                        <div className="flex items-center gap-4">
                            <Button disabled={processing || Boolean(clientMessengerError)}>Save</Button>

                            <Transition
                                show={recentlySuccessful}
                                enter="transition ease-in-out"
                                enterFrom="opacity-0"
                                leave="transition ease-in-out"
                                leaveTo="opacity-0"
                            >
                                <p role="status" className="text-sm text-neutral-600">
                                    Saved
                                </p>
                            </Transition>
                        </div>
                    </form>
                </div>
            </SettingsLayout>
        </AppLayout>
    );
}
