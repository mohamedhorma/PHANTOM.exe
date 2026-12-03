import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuLabel, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { useOffline } from '@/hooks/use-offline';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { Cloud, CloudAlert, CloudOff, CloudUpload, LoaderCircle } from 'lucide-react';
import { PendingSubmission } from './pending-submission';

/**
 * Header indicator: connection state and submissions waiting to be sent.
 * Hidden while online with nothing pending.
 */
export function SyncStatus() {
    const { modes, dir } = usePage<SharedData>().props;
    const { t } = useTrans();
    const { online, syncing, needsLogin, items } = useOffline();

    if (!modes.offline || (online && items.length === 0)) return null;

    const rejected = items.some((item) => item.status === 'rejected');
    const Icon = syncing ? LoaderCircle : !online ? CloudOff : rejected || needsLogin ? CloudAlert : items.length ? CloudUpload : Cloud;
    const label = !online ? t('offline.status_offline') : t('offline.status_pending', { count: items.length });

    return (
        <DropdownMenu dir={dir}>
            <DropdownMenuTrigger asChild>
                <Button variant="ghost" size="icon" className="relative h-9 w-9" aria-label={label} title={label}>
                    <Icon
                        className={cn(
                            'size-5',
                            syncing && 'animate-spin',
                            (rejected || needsLogin) && 'text-destructive',
                            !online && 'text-muted-foreground',
                        )}
                    />
                    {items.length > 0 && (
                        <span className="bg-primary text-primary-foreground absolute end-1 top-1 flex min-w-4 items-center justify-center rounded-full px-1 text-[10px] leading-4 font-semibold">
                            {items.length > 9 ? '9+' : items.length}
                        </span>
                    )}
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-80">
                <DropdownMenuLabel>{label}</DropdownMenuLabel>
                {!online && <p className="text-muted-foreground px-2 pb-2 text-xs">{t('offline.offline_help')}</p>}
                <DropdownMenuSeparator />
                {items.length === 0 ? (
                    <p className="text-muted-foreground px-2 py-4 text-center text-sm">{t('offline.nothing_pending')}</p>
                ) : (
                    <ul className="max-h-80 space-y-3 overflow-y-auto px-2 py-2">
                        {items.map((item) => (
                            <li key={item.id} className="space-y-1">
                                <p className="text-sm font-medium">{item.missionTitle}</p>
                                <PendingSubmission item={item} compact />
                            </li>
                        ))}
                    </ul>
                )}
                <DropdownMenuSeparator />
                <Link href={route('offline.index')} className="hover:bg-accent block rounded-sm px-2 py-1.5 text-sm">
                    {t('offline.manage')}
                </Link>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
