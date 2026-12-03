import { type TableQuery } from '@/types';
import { router } from '@inertiajs/react';
import { useCallback, useState } from 'react';

export type TableQueryChanges = Partial<Omit<TableQuery, 'filter'>> & {
    filter?: Record<string, string | null>;
    page?: number;
};

/** Drop empty values so the URL only carries what is actually applied. */
function compact(query: TableQueryChanges): Record<string, unknown> {
    const filter = Object.fromEntries(Object.entries(query.filter ?? {}).filter(([, value]) => value !== null && value !== ''));

    return Object.fromEntries(
        Object.entries({ ...query, filter }).filter(([, value]) => {
            if (value === null || value === undefined || value === '') return false;
            if (typeof value === 'object' && Object.keys(value).length === 0) return false;
            return true;
        }),
    );
}

/**
 * Table state lives in the URL query string (search, sort, filters, page),
 * so filters never leak between pages and every view can be shared or reloaded.
 */
export function useTableQuery(query: TableQuery) {
    const [processing, setProcessing] = useState(false);

    const apply = useCallback(
        (changes: TableQueryChanges) => {
            // Any change other than the page itself starts again from page 1.
            const next: TableQueryChanges = {
                ...query,
                ...changes,
                filter: { ...query.filter, ...changes.filter },
                page: changes.page,
            };

            router.get(window.location.pathname, compact(next) as Record<string, string>, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            });
        },
        [query],
    );

    const reset = useCallback(
        () =>
            router.get(window.location.pathname, query.per_page ? { per_page: query.per_page } : {}, {
                preserveState: true,
                replace: true,
            }),
        [query.per_page],
    );

    const activeFilters = Object.values(query.filter).filter((value) => value !== '' && value !== null).length + (query.search ? 1 : 0);

    return { apply, reset, processing, activeFilters };
}
