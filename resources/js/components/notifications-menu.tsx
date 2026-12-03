import { namedIcon } from '@/components/named-icon';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuLabel, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { useTrans } from '@/hooks/use-trans';
import { formatRelative } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { router, usePage } from '@inertiajs/react';
import { Award, Bell, TrendingUp } from 'lucide-react';

export function NotificationsMenu() {
    const { notifications, dir } = usePage<SharedData>().props;
    const { t, locale } = useTrans();

    if (!notifications) return null;

    const markRead = () => router.post(route('notifications.read'), {}, { preserveScroll: true, preserveState: true, only: ['notifications'] });

    return (
        <DropdownMenu dir={dir}>
            <DropdownMenuTrigger asChild>
                <Button variant="ghost" size="icon" className="relative h-9 w-9" aria-label={t('notifications.title')}>
                    <Bell className="size-5" />
                    {notifications.unread > 0 && (
                        <span className="bg-destructive text-destructive-foreground absolute end-1 top-1 flex min-w-4 items-center justify-center rounded-full px-1 text-[10px] leading-4 font-semibold">
                            {notifications.unread > 9 ? '9+' : notifications.unread}
                        </span>
                    )}
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-80">
                <div className="flex items-center justify-between gap-2 pe-1">
                    <DropdownMenuLabel>{t('notifications.title')}</DropdownMenuLabel>
                    {notifications.unread > 0 && (
                        <Button variant="link" size="sm" className="h-auto px-1 text-xs" onClick={markRead}>
                            {t('notifications.mark_read')}
                        </Button>
                    )}
                </div>
                <DropdownMenuSeparator />
                {notifications.items.length === 0 ? (
                    <p className="text-muted-foreground px-2 py-6 text-center text-sm">{t('notifications.empty')}</p>
                ) : (
                    <ul className="max-h-80 overflow-y-auto">
                        {notifications.items.map((item) => {
                            const Icon = item.kind === 'level' ? TrendingUp : namedIcon(item.icon, Award);

                            return (
                                <li key={item.id} className={cn('flex gap-3 rounded-sm px-2 py-2 text-sm', !item.read && 'bg-accent/50')}>
                                    <Icon className="text-primary mt-0.5 size-4 shrink-0" aria-hidden />
                                    <div className="min-w-0">
                                        <p className="leading-snug">{item.text}</p>
                                        <p className="text-muted-foreground text-xs">{formatRelative(item.created_at, locale)}</p>
                                    </div>
                                </li>
                            );
                        })}
                    </ul>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
