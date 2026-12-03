import { PendingSubmission } from '@/components/offline/pending-submission';
import { formatBytes } from '@/components/offline/save-offline-button';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useOffline } from '@/hooks/use-offline';
import { useTrans } from '@/hooks/use-trans';
import AppLayout from '@/layouts/app-layout';
import { formatRelative } from '@/lib/format';
import { canSaveOffline, listSaved, removeSaved, type SavedItem } from '@/lib/offline/downloads';
import { Head, Link } from '@inertiajs/react';
import { CloudOff, Trash2, Wifi } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';

/**
 * What this browser keeps for offline use: content the player saved, and
 * mission answers waiting to be sent. Both live only in this browser.
 */
export default function OfflineIndex() {
    const { t, locale } = useTrans();
    const { online, items } = useOffline();
    const [saved, setSaved] = useState<SavedItem[]>([]);
    const [usage, setUsage] = useState<{ usage: number; quota: number } | null>(null);
    const [supported, setSupported] = useState(true);

    const refresh = useCallback(async () => {
        setSaved(await listSaved());
        const estimate = await navigator.storage?.estimate?.();
        if (estimate?.quota) setUsage({ usage: estimate.usage ?? 0, quota: estimate.quota });
    }, []);

    useEffect(() => {
        setSupported(canSaveOffline());
        void refresh();
    }, [refresh]);

    const title = t('offline.page_title');

    return (
        <AppLayout breadcrumbs={[{ title, href: route('offline.index') }]}>
            <Head title={title} />
            <div className="mx-auto w-full max-w-3xl space-y-6 p-4 md:p-6">
                <PageHeader title={title} description={t('offline.page_description')} />

                <p className="text-muted-foreground flex items-center gap-2 text-sm" role="status">
                    {online ? <Wifi className="size-4" aria-hidden /> : <CloudOff className="size-4" aria-hidden />}
                    {online ? t('offline.status_online') : t('offline.status_offline')}
                </p>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('offline.pending_section')}</CardTitle>
                        <CardDescription>{t('offline.pending_help')}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        {items.length === 0 ? (
                            <p className="text-muted-foreground text-sm">{t('offline.nothing_pending')}</p>
                        ) : (
                            <ul className="space-y-4">
                                {items.map((item) => (
                                    <li key={item.id} className="space-y-1">
                                        <p className="text-sm font-medium">
                                            <Link href={item.pageUrl} className="underline-offset-4 hover:underline">
                                                {item.missionTitle}
                                            </Link>{' '}
                                            <span className="text-muted-foreground font-normal">· {formatRelative(item.createdAt, locale)}</span>
                                        </p>
                                        <PendingSubmission item={item} compact />
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('offline.saved_section')}</CardTitle>
                        <CardDescription>{supported ? t('offline.saved_help') : t('offline.unsupported')}</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {saved.length === 0 ? (
                            <p className="text-muted-foreground text-sm">{t('offline.nothing_saved')}</p>
                        ) : (
                            <ul className="divide-y rounded-lg border">
                                {saved.map((item) => (
                                    <li key={item.url} className="flex items-center gap-3 p-3">
                                        <div className="min-w-0 flex-1">
                                            <Link href={item.url} className="block truncate font-medium underline-offset-4 hover:underline">
                                                {item.title}
                                            </Link>
                                            <p className="text-muted-foreground text-xs">
                                                {t(`offline.kinds.${item.kind}`)} · {formatBytes(item.bytes)} ·{' '}
                                                {t('offline.saved_at', { when: formatRelative(item.savedAt, locale) })}
                                            </p>
                                        </div>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            aria-label={t('offline.remove')}
                                            title={t('offline.remove')}
                                            onClick={() => void removeSaved(item.url).then(refresh)}
                                        >
                                            <Trash2 />
                                        </Button>
                                    </li>
                                ))}
                            </ul>
                        )}
                        {usage && (
                            <p className="text-muted-foreground text-xs">
                                {t('offline.storage', { used: formatBytes(usage.usage), quota: formatBytes(usage.quota) })}
                            </p>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
