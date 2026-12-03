import { HttpError, requestJson } from '@/lib/http';
import { type MissionResult } from '@/types';
import { idb } from './db';

/**
 * Mission submissions made without network, kept in IndexedDB and sent when
 * the connection is back.
 *
 * Reliability:
 * - Each submission carries the client_id generated when the player answered.
 *   The server stores it once per user, so a submission sent twice (retry after
 *   a lost response, two tabs syncing) is only counted once.
 * - Only one tab syncs at a time (Web Locks when available).
 * - Network and server errors are retried with a growing delay; refusals
 *   (validation, mission locked or removed) are kept as "rejected" with the
 *   server's reason until the player discards them.
 * - An expired session stops syncing until the player signs in again; nothing is lost.
 */

export type QueueStatus = 'pending' | 'rejected';

export type QueueValue = string | number | boolean | null | File | Blob | QueueValue[] | { [key: string]: QueueValue };

export interface QueuedSubmission {
    /** The submission's client_id. */
    id: string;
    userId: number;
    missionSlug: string;
    missionTitle: string;
    /** Where the submission is sent. */
    url: string;
    /** The mission page, reloaded after the submission is synced. */
    pageUrl: string;
    data: Record<string, QueueValue>;
    createdAt: string;
    attempts: number;
    status: QueueStatus;
    error: string | null;
    nextAttemptAt: number;
}

export interface SyncedSubmission {
    item: QueuedSubmission;
    result: MissionResult;
}

interface OfflineState {
    userId: number | null;
    online: boolean;
    syncing: boolean;
    /** The session expired: syncing waits for the player to sign in again. */
    needsLogin: boolean;
    items: QueuedSubmission[];
}

// ----- Store (read with useSyncExternalStore, see hooks/use-offline.ts) -----

let state: OfflineState = {
    userId: null,
    online: typeof navigator === 'undefined' ? true : navigator.onLine,
    syncing: false,
    needsLogin: false,
    items: [],
};
const listeners = new Set<() => void>();
const syncedListeners = new Set<(synced: SyncedSubmission[]) => void>();
const channel = typeof BroadcastChannel !== 'undefined' ? new BroadcastChannel('engine-offline') : null;

function setState(patch: Partial<OfflineState>) {
    state = { ...state, ...patch };
    listeners.forEach((listener) => listener());
}

export const offlineStore = {
    subscribe(listener: () => void) {
        listeners.add(listener);
        return () => void listeners.delete(listener);
    },
    getSnapshot: () => state,
};

/** Called with the submissions that reached the server, after each sync. */
export function onSynced(listener: (synced: SyncedSubmission[]) => void) {
    syncedListeners.add(listener);
    return () => void syncedListeners.delete(listener);
}

async function reload() {
    if (state.userId === null || !idb.supported()) return;
    const all = await idb.all<QueuedSubmission>('queue');
    setState({ items: all.filter((item) => item.userId === state.userId).sort((a, b) => a.createdAt.localeCompare(b.createdAt)) });
}

function changed() {
    channel?.postMessage('changed');
    return reload();
}

// ----- Setup -----

let started = false;

export function startOfflineQueue(userId: number) {
    setState({ userId, needsLogin: false });
    void reload().then(() => syncNow());

    if (started) return;
    started = true;

    channel?.addEventListener('message', () => void reload());
    window.addEventListener('online', () => {
        setState({ online: true });
        void syncNow({ force: true });
    });
    window.addEventListener('offline', () => setState({ online: false }));
    document.addEventListener('visibilitychange', () => document.visibilityState === 'visible' && void syncNow());
    // Retries due by their backoff.
    window.setInterval(() => state.items.some((item) => item.status === 'pending') && void syncNow(), 15_000);
}

// ----- Queue operations -----

export async function enqueue(submission: Omit<QueuedSubmission, 'attempts' | 'status' | 'error' | 'nextAttemptAt' | 'createdAt' | 'userId'>) {
    if (state.userId === null) throw new Error('Offline queue not started');

    await idb.put<QueuedSubmission>('queue', {
        ...submission,
        userId: state.userId,
        createdAt: new Date().toISOString(),
        attempts: 0,
        status: 'pending',
        error: null,
        nextAttemptAt: 0,
    });
    await changed();
    void syncNow();
}

export async function discard(id: string) {
    await idb.delete('queue', id);
    await changed();
}

// ----- Sync -----

/** Wait before the next attempt: 5 s, 10 s, 20 s… up to 5 minutes. */
const backoff = (attempts: number) => Math.min(5_000 * 2 ** Math.max(0, attempts - 1), 300_000);

function toFormData(data: Record<string, QueueValue>, form = new FormData(), prefix = ''): FormData {
    for (const [key, value] of Object.entries(data)) {
        const name = prefix ? `${prefix}[${key}]` : key;
        if (value === null || value === undefined) continue;
        if (value instanceof Blob) form.append(name, value);
        else if (Array.isArray(value)) toFormData(Object.fromEntries(value.map((v, i) => [String(i), v])), form, name);
        else if (typeof value === 'object') toFormData(value, form, name);
        else form.append(name, typeof value === 'boolean' ? (value ? '1' : '0') : String(value));
    }
    return form;
}

async function send(item: QueuedSubmission): Promise<MissionResult> {
    const body = toFormData({ ...item.data, client_id: item.id });
    return requestJson<MissionResult>(item.url, { method: 'POST', body });
}

type Outcome = 'done' | 'rejected' | 'retry' | 'stop';

async function attempt(item: QueuedSubmission, synced: SyncedSubmission[], retriedCsrf = false): Promise<Outcome> {
    try {
        const result = await send(item);
        await idb.delete('queue', item.id);
        synced.push({ item, result });
        return 'done';
    } catch (error) {
        if (!(error instanceof HttpError)) {
            // No network (or it dropped): try again later.
            await idb.put('queue', { ...item, attempts: item.attempts + 1, nextAttemptAt: Date.now() + backoff(item.attempts + 1) });
            return 'stop';
        }

        if (error.status === 419 && !retriedCsrf) {
            // CSRF token expired: any page response renews the cookie, then try once more.
            await fetch('/offline', { credentials: 'same-origin' }).catch(() => undefined);
            return attempt(item, synced, true);
        }

        if (error.status === 401 || error.status === 419) {
            setState({ needsLogin: true });
            return 'stop';
        }

        if ([403, 404, 409, 410, 422].includes(error.status)) {
            const reason = Object.values(error.errors)[0]?.[0] ?? error.message;
            await idb.put('queue', { ...item, attempts: item.attempts + 1, status: 'rejected', error: reason });
            return 'rejected';
        }

        // 429 or server error.
        await idb.put('queue', {
            ...item,
            attempts: item.attempts + 1,
            nextAttemptAt: Date.now() + backoff(item.attempts + 1),
            error: error.message,
        });
        return 'retry';
    }
}

async function runSync(force: boolean) {
    const synced: SyncedSubmission[] = [];
    setState({ syncing: true });

    try {
        await reload();
        const due = state.items.filter((item) => item.status === 'pending' && (force || item.nextAttemptAt <= Date.now()));

        for (const item of due) {
            if ((await attempt(item, synced)) === 'stop') break;
        }
    } finally {
        setState({ syncing: false });
        await changed();
        if (synced.length > 0) syncedListeners.forEach((listener) => listener(synced));
    }
}

/** Send what is due. `force` ignores the retry delays (the player asked, or the network came back). */
export async function syncNow({ force = false }: { force?: boolean } = {}) {
    if (state.userId === null || state.syncing || state.needsLogin || !navigator.onLine || !idb.supported()) return;
    if (!state.items.some((item) => item.status === 'pending')) return;

    // One tab at a time; the others skip this round.
    if (navigator.locks) {
        await navigator.locks.request('engine-offline-sync', { ifAvailable: true }, async (lock) => {
            if (lock) await runSync(force);
        });
    } else {
        await runSync(force);
    }
}

/** Put a rejected submission back in line, e.g. after the mission was unlocked. */
export async function retry(id: string) {
    const item = await idb.get<QueuedSubmission>('queue', id);
    if (!item) return;
    await idb.put('queue', { ...item, status: 'pending', error: null, nextAttemptAt: 0 });
    await changed();
    await syncNow({ force: true });
}
