import { Button } from '@/components/ui/button';
import { useOffline } from '@/hooks/use-offline';
import { useTrans } from '@/hooks/use-trans';
import { discard, type QueuedSubmission, retry, syncNow } from '@/lib/offline/queue';
import { AlertTriangle, CloudUpload, LoaderCircle, RotateCcw, Trash2 } from 'lucide-react';

/** A submission waiting in the offline queue: its state and what the player can do about it. */
export function PendingSubmission({ item, compact = false }: { item: QueuedSubmission; compact?: boolean }) {
    const { t } = useTrans();
    const { online, syncing, needsLogin } = useOffline();
    const rejected = item.status === 'rejected';

    const message = rejected
        ? t('offline.rejected', { reason: item.error ?? '' })
        : needsLogin
          ? t('offline.needs_login')
          : !online
            ? t('offline.waiting_network')
            : syncing
              ? t('offline.syncing')
              : t('offline.waiting_retry');

    return (
        <div className={compact ? 'space-y-2' : 'bg-muted/50 space-y-3 rounded-lg border p-4'} role="status">
            <p className="flex items-start gap-2 text-sm">
                {rejected ? (
                    <AlertTriangle className="text-destructive mt-0.5 size-4 shrink-0" aria-hidden />
                ) : syncing ? (
                    <LoaderCircle className="text-primary mt-0.5 size-4 shrink-0 animate-spin" aria-hidden />
                ) : (
                    <CloudUpload className="text-primary mt-0.5 size-4 shrink-0" aria-hidden />
                )}
                <span>
                    {!compact && <span className="block font-medium">{rejected ? t('offline.rejected_title') : t('offline.pending_title')}</span>}
                    {message}
                </span>
            </p>
            <div className="flex flex-wrap gap-2">
                {rejected ? (
                    <Button size="sm" variant="outline" onClick={() => void retry(item.id)} disabled={!online}>
                        <RotateCcw /> {t('offline.retry_send')}
                    </Button>
                ) : (
                    online &&
                    !needsLogin && (
                        <Button size="sm" variant="outline" onClick={() => void syncNow({ force: true })} disabled={syncing}>
                            <RotateCcw /> {t('offline.sync_now')}
                        </Button>
                    )
                )}
                <Button
                    size="sm"
                    variant="ghost"
                    onClick={() => {
                        if (window.confirm(t('offline.discard_confirm'))) void discard(item.id);
                    }}
                >
                    <Trash2 /> {t('offline.discard')}
                </Button>
            </div>
        </div>
    );
}
