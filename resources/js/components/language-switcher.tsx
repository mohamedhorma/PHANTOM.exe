import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { useTrans } from '@/hooks/use-trans';
import { syncDocumentLanguage } from '@/lib/locale';
import { type SharedData } from '@/types';
import { router, usePage } from '@inertiajs/react';
import { Check, Languages } from 'lucide-react';

export function LanguageSwitcher() {
    const { locales, locale } = usePage<SharedData>().props;
    const { t } = useTrans();

    const change = (code: string) => {
        if (code === locale) return;

        router.post(
            route('locale.update'),
            { locale: code },
            {
                preserveScroll: true,
                onSuccess: (page) => syncDocumentLanguage(page.props as unknown as SharedData),
            },
        );
    };

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button variant="ghost" size="sm" className="h-9 gap-2 px-2">
                    <Languages className="size-4" />
                    <span className="hidden sm:inline">{locales.find((l) => l.code === locale)?.name}</span>
                    <span className="sr-only">{t('common.language')}</span>
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                {locales.map((option) => (
                    <DropdownMenuItem key={option.code} onClick={() => change(option.code)} lang={option.code}>
                        <span className="flex-1">{option.name}</span>
                        {option.code === locale && <Check className="size-4" />}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
