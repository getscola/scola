import AuthLayoutTemplate from '@/layouts/auth/auth-simple-layout';
import { type ReactNode } from 'react';

export default function AuthLayout({
    children,
    title,
    description,
    headerAction,
    ...props
}: {
    children: ReactNode;
    title: string;
    description?: string;
    headerAction?: ReactNode;
}) {
    return (
        <AuthLayoutTemplate title={title} description={description} headerAction={headerAction} {...props}>
            {children}
        </AuthLayoutTemplate>
    );
}
