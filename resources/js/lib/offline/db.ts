/**
 * Minimal IndexedDB access for offline data (no library needed):
 * - queue:     mission submissions waiting to be sent (see queue.ts)
 * - downloads: content the user saved for offline (see downloads.ts)
 *
 * The offline fallback page (resources/views/offline.blade.php) reads the
 * "downloads" store directly, so keep its name and fields in sync.
 */
const DB_NAME = 'engine-offline';
const DB_VERSION = 1;

export type StoreName = 'queue' | 'downloads';

let opening: Promise<IDBDatabase> | null = null;

function open(): Promise<IDBDatabase> {
    opening ??= new Promise((resolve, reject) => {
        const request = indexedDB.open(DB_NAME, DB_VERSION);
        request.onupgradeneeded = () => {
            const db = request.result;
            if (!db.objectStoreNames.contains('queue')) db.createObjectStore('queue', { keyPath: 'id' });
            if (!db.objectStoreNames.contains('downloads')) db.createObjectStore('downloads', { keyPath: 'url' });
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => {
            opening = null;
            reject(request.error);
        };
    });

    return opening;
}

async function run<T>(store: StoreName, mode: IDBTransactionMode, action: (store: IDBObjectStore) => IDBRequest<T>): Promise<T> {
    const db = await open();

    return new Promise<T>((resolve, reject) => {
        const transaction = db.transaction(store, mode);
        const request = action(transaction.objectStore(store));
        transaction.oncomplete = () => resolve(request.result);
        transaction.onerror = () => reject(transaction.error);
        transaction.onabort = () => reject(transaction.error);
    });
}

export const idb = {
    supported: () => typeof indexedDB !== 'undefined',
    all: <T>(store: StoreName) => run<T[]>(store, 'readonly', (s) => s.getAll() as IDBRequest<T[]>),
    get: <T>(store: StoreName, key: string) => run<T | undefined>(store, 'readonly', (s) => s.get(key) as IDBRequest<T | undefined>),
    put: <T>(store: StoreName, value: T) => run(store, 'readwrite', (s) => s.put(value)),
    delete: (store: StoreName, key: string) => run(store, 'readwrite', (s) => s.delete(key)),
    clear: (store: StoreName) => run(store, 'readwrite', (s) => s.clear()),
};
