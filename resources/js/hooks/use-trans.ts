import { type SharedData, type Translations } from '@/types';
import { usePage } from '@inertiajs/react';
import { useCallback } from 'react';

type Replacements = Record<string, string | number>;

function lookup(translations: Translations, key: string): string | undefined {
    let node: string | Translations | undefined = translations;

    for (const part of key.split('.')) {
        if (node === undefined || typeof node === 'string') return undefined;
        node = node[part];
    }

    return typeof node === 'string' ? node : undefined;
}

/**
 * Translate interface strings shared by the server for the active language.
 *
 * Keys are dot paths into lang/{locale}/ui.php (e.g. `users.title`) and
 * placeholders use Laravel's `:name` syntax. A missing key returns the key
 * itself, so gaps are visible instead of silently falling back.
 */
export function useTrans() {
    const { translations, locale, dir } = usePage<SharedData>().props;

    const t = useCallback(
        (key: string, replacements: Replacements = {}): string => {
            const value = lookup(translations, key) ?? key;

            // Whole names only, so `:to` does not eat the start of `:total`.
            return value.replace(/:([A-Za-z_]+)/g, (match, name: string) => (name in replacements ? String(replacements[name]) : match));
        },
        [translations],
    );

    return { t, locale, dir, isRtl: dir === 'rtl' };
}
