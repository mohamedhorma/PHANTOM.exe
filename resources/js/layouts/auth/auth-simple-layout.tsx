import AppLogoIcon from '@/components/app-logo-icon';
import AppearanceToggleDropdown from '@/components/appearance-dropdown';
import { FlashToaster } from '@/components/flash-toaster';
import { LanguageSwitcher } from '@/components/language-switcher';
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';

interface AuthLayoutProps {
    children: React.ReactNode;
    title?: string;
    description?: string;
}

/** Sign-in and account screens: the site's identity, the form, and language/appearance switches. */
export default function AuthSimpleLayout({ children, title, description }: AuthLayoutProps) {
    const { identity } = usePage<SharedData>().props;

    return (
        <div className="bg-background flex min-h-svh flex-col">
            <Head title={title} />
            <div className="flex justify-end gap-1 p-3">
                <LanguageSwitcher />
                <AppearanceToggleDropdown />
            </div>
            <main id="main-content" className="flex flex-1 flex-col items-center justify-center px-6 pb-16">
                <div className="w-full max-w-sm">
                    <div className="flex flex-col gap-8">
                        <div className="flex flex-col items-center gap-4">
                            <Link href={route('home')} className="flex flex-col items-center gap-2 rounded-md font-medium">
                                {identity.logo ? (
                                    <img src={identity.logo} alt="" className="size-12 rounded-md object-contain" />
                                ) : (
                                    <span className="bg-primary text-primary-foreground flex size-12 items-center justify-center rounded-xl">
                                        <AppLogoIcon className="size-7 fill-current" aria-hidden />
                                    </span>
                                )}
                                <span className="text-muted-foreground text-sm">{identity.name}</span>
                            </Link>

                            <div className="space-y-2 text-center">
                                <h1 className="text-xl font-semibold tracking-tight">{title}</h1>
                                {description && <p className="text-muted-foreground text-sm text-balance">{description}</p>}
                            </div>
                        </div>
                        {children}
                    </div>
                </div>
            </main>
            <FlashToaster />
        </div>
    );
}
