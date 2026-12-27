import { Head } from '@inertiajs/react';

interface ErrorPageProps {
    status: 403 | 404;
}

const TITLES: Record<ErrorPageProps['status'], string> = {
    403: 'Access denied',
    404: 'Page not found',
};

export default function ErrorPage({ status }: ErrorPageProps) {
    const title = TITLES[status];

    return (
        <>
            <Head title={title} />
            <main>
                <h1>{status}</h1>
                <p>{title}</p>
            </main>
        </>
    );
}
