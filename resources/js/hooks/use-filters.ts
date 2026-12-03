import { router } from '@inertiajs/react';
import { useCallback } from 'react';

type Filters = Record<string, string | undefined>;

/**
 * Keeps list filters in the URL: `apply({ type: 'quiz' })` reloads the
 * current page with the merged query, keeping scroll and component state.
 */
export function useFilters(url: string, current: Filters) {
    return useCallback(
        (changes: Filters) => {
            const query = Object.fromEntries(
                Object.entries({ ...current, ...changes, page: undefined }).filter(([, value]) => value !== undefined && value !== ''),
            );

            router.get(url, query, { preserveState: true, preserveScroll: true, replace: true });
        },
        [url, current],
    );
}
