import { SpinTheWheel } from '@/components/spin-the-wheel';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Spin-the-Wheel', href: '/tools/spin-wheel' }];

export default function SpinWheelPage() {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Spin-the-Wheel Tiebreaker" />

            <div className="flex flex-col gap-5 p-3 sm:p-4 md:gap-6 md:p-5 lg:gap-7 lg:p-8">
                <header className="border-b border-[#E3ECF6] pb-5">
                    <h1 className="text-[22px] font-semibold tracking-tight text-[#102A43] md:text-[26px]">Spin-the-Wheel Tiebreaker</h1>
                    <p className="mt-1 text-[13px] text-[#486581]">
                        Enter custom options and spin for a quick, casual choice. Never affects formal polls or elections.
                    </p>
                </header>

                <SpinTheWheel />
            </div>
        </AppLayout>
    );
}
