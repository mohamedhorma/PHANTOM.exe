import { Button } from '@/components/ui/button';
import { useTrans } from '@/hooks/use-trans';
import { canSaveOffline, isSaved, removeSaved, saveForOffline } from '@/lib/offline/downloads';
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { CheckCircle2, Download, LoaderCircle, RefreshCw } from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';

/** Same-origin uploaded files (`/storage/...`) found anywhere in the page's data. */
export function mediaUrls(value: unknown, found = new Set<string>()): string[] {
    if (typeof value === 'string') {
        try {
            const url = new URL(value, window.location.origin);
            if (url.origin === window.location.origin && url.pathname.startsWith('/storage/')) found.add(url.href);
        } catch {
            // not a URL
        }
    } else if (Array.isArray(value)) {
        value.forEach((item) => mediaUrls(item, found));
    } else if (value && typeof value === 'object') {
        Object.values(value).forEach((item) => mediaUrls(item, found));
    }

    return [...found];
}

type Kind = 'article' | 'page' | 'mission';

/**
 * "Save for offline": stores this page and its media so it opens without
 * network. Only offered when a service worker is active to serve the copy;
 * nothing is promised offline unless it was saved this way (or visited).
 */
export function SaveOfflineButton({ title, kind, content }: { title: string; kind: Kind; content: unknown }) {
    const { t } = useTrans();
    const { modes } = usePage<SharedData>().props;
    const version = usePage().version;
    const [available, setAvailable] = useState(false);
    const [saved, setSaved] = useState(false);
    const [busy, setBusy] = useState(false);
    const url = typeof window === 'undefined' ? '' : window.location.pathname + window.location.search;

    useEffect(() => {
        setAvailable(canSaveOffline());
        void isSaved(url).then(setSaved);
    }, [url]);

    if (!modes.offline || !available) return null;

    const save = async () => {
        setBusy(true);
        try {
            const item = await saveForOffline({ url, title, kind, kindLabel: t(`offline.kinds.${kind}`), media: mediaUrls(content) }, version);
            setSaved(true);
            toast.success(t('offline.saved_done', { size: formatBytes(item.bytes) }));
        } catch {
            toast.error(t('offline.save_failed'));
        } finally {
            setBusy(false);
        }
    };

    const remove = async () => {
        setBusy(true);
        await removeSaved(url);
        setSaved(false);
        setBusy(false);
        toast.success(t('offline.removed'));
    };

    if (!saved) {
        return (
            <Button variant="outline" size="sm" onClick={() => void save()} disabled={busy || !navigator.onLine}>
                {busy ? <LoaderCircle className="animate-spin" /> : <Download />} {t('offline.save')}
            </Button>
        );
    }

    return (
        <div className="flex items-center gap-1">
            <Button variant="outline" size="sm" onClick={() => void remove()} disabled={busy} title={t('offline.remove')}>
                <CheckCircle2 className="text-success" /> {t('offline.saved_label')}
            </Button>
            <Button
                variant="ghost"
                size="icon"
                className="size-8"
                onClick={() => void save()}
                disabled={busy || !navigator.onLine}
                aria-label={t('offline.update')}
                title={t('offline.update')}
            >
                <RefreshCw className={busy ? 'animate-spin' : undefined} />
            </Button>
        </div>
    );
}

export function formatBytes(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 ** 2) return `${(bytes / 1024).toFixed(0)} KB`;
    return `${(bytes / 1024 ** 2).toFixed(1)} MB`;
}
