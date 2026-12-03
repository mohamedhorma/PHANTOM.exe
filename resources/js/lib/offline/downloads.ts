import { idb } from './db';

/**
 * Content the user explicitly saves for offline use: the page (as a full
 * HTML document and as Inertia data, for both ways of opening it) and its
 * media files. The service worker serves these copies when the network is
 * down (see resources/pwa/service-worker.js, which uses the same cache names).
 *
 * Unlike pages merely visited, saved content stays until the user removes
 * it or signs out.
 */
const HTML = 'downloads-html';
const DATA = 'downloads-data';
const MEDIA = 'downloads-media';

export interface SavedItem {
    url: string;
    title: string;
    kind: string;
    /** Shown by the offline fallback page, which has no translations of its own. */
    kindLabel: string;
    media: string[];
    bytes: number;
    savedAt: string;
}

/** Saving only makes sense when a service worker controls the page to serve the copies. */
export function canSaveOffline(): boolean {
    return typeof window !== 'undefined' && 'caches' in window && !!navigator.serviceWorker?.controller && idb.supported();
}

const sizeOf = async (response: Response) => (await response.clone().blob()).size;

export async function saveForOffline(item: Omit<SavedItem, 'bytes' | 'savedAt'>, inertiaVersion: string | null): Promise<SavedItem> {
    const html = await fetch(item.url, { credentials: 'same-origin', headers: { Accept: 'text/html' } });
    const data = await fetch(item.url, {
        credentials: 'same-origin',
        headers: {
            'X-Inertia': 'true',
            'X-Inertia-Version': inertiaVersion ?? '',
            'X-Requested-With': 'XMLHttpRequest',
            Accept: 'text/html, application/xhtml+xml',
        },
    });
    if (!html.ok || !data.ok || html.redirected) throw new Error(`Could not download ${item.url}`);

    let bytes = (await sizeOf(html)) + (await sizeOf(data));
    await (await caches.open(HTML)).put(item.url, html);
    await (await caches.open(DATA)).put(item.url, data);

    const mediaCache = await caches.open(MEDIA);
    const media: string[] = [];
    for (const url of [...new Set(item.media)]) {
        const response = await fetch(url, { credentials: 'same-origin' }).catch(() => null);
        if (response?.ok) {
            bytes += await sizeOf(response);
            await mediaCache.put(url, response);
            media.push(url);
        }
    }

    const saved: SavedItem = { ...item, media, bytes, savedAt: new Date().toISOString() };
    await idb.put('downloads', saved);

    return saved;
}

export async function listSaved(): Promise<SavedItem[]> {
    if (!idb.supported()) return [];
    return (await idb.all<SavedItem>('downloads')).sort((a, b) => b.savedAt.localeCompare(a.savedAt));
}

export async function isSaved(url: string): Promise<boolean> {
    return idb.supported() && (await idb.get<SavedItem>('downloads', url)) !== undefined;
}

export async function removeSaved(url: string) {
    const item = await idb.get<SavedItem>('downloads', url);
    await idb.delete('downloads', url);
    if (!('caches' in window)) return;

    await (await caches.open(HTML)).delete(url);
    await (await caches.open(DATA)).delete(url);

    // Keep media still used by another saved item.
    const stillUsed = new Set((await listSaved()).flatMap((saved) => saved.media));
    const mediaCache = await caches.open(MEDIA);
    await Promise.all((item?.media ?? []).filter((media) => !stillUsed.has(media)).map((media) => mediaCache.delete(media)));
}

/** Everything saved by the signed-in user (on sign-out or when another user signs in). */
export async function clearSaved() {
    if (idb.supported()) await idb.clear('downloads');
    if ('caches' in window) await Promise.all([HTML, DATA, MEDIA].map((name) => caches.delete(name)));
}
