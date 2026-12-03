import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import { type LocaleMeta } from '@/types/admin';
import { usePage } from '@inertiajs/react';
import { useState } from 'react';

interface TranslatableInputProps {
    id: string;
    value: Record<string, string> | null | undefined;
    onChange: (value: Record<string, string>) => void;
    multiline?: boolean;
    mono?: boolean;
    invalid?: boolean;
    /** Locales with their own validation error. */
    errorLocales?: string[];
}

/**
 * One text in every language: a tab per locale, with a dot on the ones
 * already filled. Arabic gets right-to-left input.
 */
export function TranslatableInput({ id, value, onChange, multiline, mono, invalid, errorLocales = [] }: TranslatableInputProps) {
    const { locales } = usePage<{ locales: LocaleMeta[] }>().props;
    const { locale: uiLocale, t } = useTrans();
    const [active, setActive] = useState(() => (locales.some((l) => l.code === uiLocale) ? uiLocale : locales[0].code));
    const current = locales.find((l) => l.code === active) ?? locales[0];
    const text = value?.[current.code] ?? '';
    const set = (next: string) => onChange({ ...(value ?? {}), [current.code]: next });

    const common = {
        id,
        value: text,
        dir: current.dir,
        lang: current.code,
        'aria-invalid': invalid || errorLocales.includes(current.code),
        className: cn(mono && 'font-mono text-xs'),
    };

    return (
        <div className="space-y-1.5">
            <div className="flex gap-1" role="tablist" aria-label={t('common.language')}>
                {locales.map((locale) => {
                    const filled = Boolean(value?.[locale.code]?.trim());
                    const hasError = errorLocales.includes(locale.code);

                    return (
                        <button
                            key={locale.code}
                            type="button"
                            role="tab"
                            aria-selected={locale.code === current.code}
                            onClick={() => setActive(locale.code)}
                            title={locale.name}
                            className={cn(
                                'inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-xs font-medium uppercase transition-colors',
                                locale.code === current.code
                                    ? 'bg-primary text-primary-foreground border-primary'
                                    : 'hover:bg-muted text-muted-foreground',
                                hasError && locale.code !== current.code && 'border-destructive text-destructive',
                            )}
                        >
                            {locale.code}
                            <span className={cn('size-1.5 rounded-full', filled ? 'bg-success' : 'bg-muted-foreground/30')} aria-hidden />
                        </button>
                    );
                })}
            </div>
            {multiline ? (
                <Textarea {...common} rows={mono ? 8 : 3} onChange={(e) => set(e.target.value)} />
            ) : (
                <Input {...common} onChange={(e) => set(e.target.value)} />
            )}
        </div>
    );
}
