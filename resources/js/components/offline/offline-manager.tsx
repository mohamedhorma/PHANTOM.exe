import { useOffline } from '@/hooks/use-offline';
import { useTrans } from '@/hooks/use-trans';
import { onSynced, startOfflineQueue } from '@/lib/offline/queue';
import { claimOfflineData, registerServiceWorker } from '@/lib/offline/register';
import { type SharedData } from '@/types';
import { router, usePage } from '@inertiajs/react';
import { WifiOff } from 'lucide-react';
import { useEffect, useRef } from 'react';
import { toast } from 'sonner';

/**
 * Mounted once by the app layout: registers the service worker, starts the
 * offline queue for the signed-in user and reports synced submissions.
 */
export function OfflineManager() {
    const { modes, auth } = usePage<SharedData>().props;
    const { t } = useTrans();
    const userId = auth.user?.id ?? null;
    const { online } = useOffline();
    const tRef = useRef(t);
    tRef.current = t;

    useEffect(() => registerServiceWorker(modes.offline), [modes.offline]);

    useEffect(() => {
        if (!modes.offline || userId === null) return;
        void claimOfflineData(userId);
        startOfflineQueue(userId);
    }, [modes.offline, userId]);

    useEffect(
        () =>
            onSynced((synced) => {
                for (const { item, result } of synced) {
                    const text = tRef.current(result.passed ? 'offline.synced_passed' : 'offline.synced_failed', { mission: item.missionTitle });
                    if (result.passed) toast.success(text);
                    else toast.warning(text);
                }
                // Show the new progress, XP and badges.
                const here = synced.some(({ item }) => item.pageUrl === window.location.pathname);
                router.reload(here ? {} : { only: ['gamification', 'notifications'] });
            }),
        [],
    );

    // A page that is neither cached nor saved: the worker answers 503 + X-Offline.
    // Say so instead of Inertia's error dialog.
    useEffect(
        () =>
            router.on('invalid', (event) => {
                if (event.detail.response.headers['x-offline']) {
                    event.preventDefault();
                    toast.error(tRef.current('offline.page_unavailable'));
                }
            }),
        [],
    );

    if (!modes.offline || online) return null;

    return (
        <div
            role="status"
            className="bg-foreground text-background fixed inset-x-0 bottom-0 z-50 flex items-center justify-center gap-2 px-4 py-2 text-center text-sm"
        >
            <WifiOff className="size-4 shrink-0" aria-hidden /> {t('offline.banner')}
        </div>
    );
}
