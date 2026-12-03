import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import { type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/react';

export default function SettingsLayout({ children }: { children: React.ReactNode }) {
    const { url } = usePage();
    const { t } = useTrans();

    const sidebarNavItems: NavItem[] = [
        { title: t('settings.profile'), url: route('profile.edit', undefined, false) },
        { title: t('settings.password'), url: route('password.edit', undefined, false) },
        { title: t('settings.appearance'), url: route('appearance', undefined, false) },
    ];

    return (
        <div className="px-4 py-6">
            <Heading title={t('settings.title')} description={t('settings.description')} />

            <div className="flex flex-col gap-8 lg:flex-row lg:gap-12">
                <aside className="w-full max-w-xl lg:w-48">
                    <nav className="flex gap-1 overflow-x-auto lg:flex-col" aria-label={t('settings.title')}>
                        {sidebarNavItems.map((item) => (
                            <Button
                                key={item.url}
                                size="sm"
                                variant="ghost"
                                asChild
                                className={cn('justify-start lg:w-full', { 'bg-muted': url.startsWith(item.url) })}
                            >
                                <Link href={item.url} prefetch aria-current={url.startsWith(item.url) ? 'page' : undefined}>
                                    {item.title}
                                </Link>
                            </Button>
                        ))}
                    </nav>
                </aside>

                <div className="flex-1 md:max-w-2xl">
                    <section className="max-w-xl space-y-12">{children}</section>
                </div>
            </div>
        </div>
    );
}
