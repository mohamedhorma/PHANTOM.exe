import { Head, router, usePage } from '@inertiajs/react';

import AppearanceTabs from '@/components/appearance-tabs';
import HeadingSmall from '@/components/heading-small';
import { useTrans } from '@/hooks/use-trans';
import { syncDocumentLanguage } from '@/lib/locale';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type SharedData } from '@/types';

import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';

export default function Appearance() {
    const { locales, locale } = usePage<SharedData>().props;
    const { t } = useTrans();

    const breadcrumbs: BreadcrumbItem[] = [{ title: t('settings.appearance'), href: '/settings/appearance' }];

    const changeLocale = (code: string) =>
        router.post(
            route('locale.update'),
            { locale: code },
            { preserveScroll: true, onSuccess: (page) => syncDocumentLanguage(page.props as unknown as SharedData) },
        );

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={t('settings.appearance')} />

            <SettingsLayout>
                <div className="space-y-6">
                    <HeadingSmall title={t('settings.appearance')} description={t('settings.appearanceDescription')} />
                    <AppearanceTabs />
                </div>

                <div className="space-y-6">
                    <HeadingSmall title={t('common.language')} description={t('settings.languageDescription')} />
                    <div className="bg-muted inline-flex gap-1 rounded-lg p-1" role="radiogroup" aria-label={t('common.language')}>
                        {locales.map((option) => (
                            <button
                                key={option.code}
                                type="button"
                                role="radio"
                                aria-checked={option.code === locale}
                                lang={option.code}
                                onClick={() => option.code !== locale && changeLocale(option.code)}
                                className={cn(
                                    'rounded-md px-3.5 py-1.5 text-sm transition-colors',
                                    option.code === locale ? 'bg-background shadow-xs' : 'text-muted-foreground hover:text-foreground',
                                )}
                            >
                                {option.name}
                            </button>
                        ))}
                    </div>
                </div>
            </SettingsLayout>
        </AppLayout>
    );
}
