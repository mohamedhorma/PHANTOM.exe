import { offlineStore } from '@/lib/offline/queue';
import { useSyncExternalStore } from 'react';

/** Network status and the submissions waiting to be sent (see lib/offline/queue.ts). */
export function useOffline() {
    return useSyncExternalStore(offlineStore.subscribe, offlineStore.getSnapshot, offlineStore.getSnapshot);
}
