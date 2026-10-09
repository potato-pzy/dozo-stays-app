import { Link } from '@inertiajs/react';
import AppLogo from '@/components/features/app/app-logo';
import { login } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSplitLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="relative grid h-dvh flex-col items-center justify-center px-8 sm:px-0 lg:max-w-none lg:grid-cols-2 lg:px-0">
            <div className="relative hidden h-full flex-col justify-between overflow-hidden bg-primary p-10 text-primary-foreground lg:flex dark:border-r">
                <div
                    aria-hidden="true"
                    className="absolute inset-0 bg-linear-to-br from-[#dbee41] via-primary to-[#b6c725]"
                />
                <div
                    aria-hidden="true"
                    className="absolute -top-24 -right-24 size-96 rounded-full bg-white/30 blur-3xl"
                />
                <Link
                    href={login()}
                    className="relative z-20 flex items-center text-lg font-medium"
                >
                    <AppLogo />
                </Link>
                <p className="relative z-20 max-w-sm font-display text-4xl leading-[1.15] italic">
                    Your new home is just a step away.
                </p>
                <p className="relative z-20 text-sm font-medium text-[#434b00]">
                    Verified listings · Zero brokerage · Move in this week
                </p>
            </div>
            <div className="w-full lg:p-8">
                <div className="mx-auto flex w-full flex-col justify-center space-y-6 sm:w-[350px]">
                    <Link
                        href={login()}
                        className="relative z-20 flex items-center justify-center lg:hidden"
                    >
                        <AppLogo />
                    </Link>
                    <div className="flex flex-col items-start gap-2 text-left sm:items-center sm:text-center">
                        <h1 className="text-2xl">{title}</h1>
                        <p className="text-sm text-balance text-muted-foreground">
                            {description}
                        </p>
                    </div>
                    {children}
                </div>
            </div>
        </div>
    );
}
