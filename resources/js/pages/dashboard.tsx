import { EmptyState } from '@/components/empty-state';
import { MissionCard } from '@/components/missions/mission-card';
import { namedIcon } from '@/components/named-icon';
import { PageHeader } from '@/components/page-header';
import { StatsCard } from '@/components/stats-card';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useTrans } from '@/hooks/use-trans';
import AppLayout from '@/layouts/app-layout';
import { formatNumber, formatRelative } from '@/lib/format';
import { type SharedData } from '@/types';
import { type LeaderboardEntry, type Mission } from '@/types/engine';
import { Head, Link, usePage } from '@inertiajs/react';
import { Award, CheckCircle2, History, PartyPopper, Sparkles, Target, XCircle } from 'lucide-react';

interface DashboardProps {
    stats: { missions: number; completed: number; available: number };
    next: Mission[];
    activity: { id: number; mission: { slug: string; title: string | null }; passed: boolean; score: number | null; created_at: string | null }[];
    badges: { slug: string; name: string | null; icon: string | null }[];
    leaderboard: LeaderboardEntry[];
}

export default function Dashboard({ stats, next, activity, badges, leaderboard }: DashboardProps) {
    const { t, locale } = useTrans();
    const { auth, gamification, navigation, modes } = usePage<SharedData>().props;
    const shortcuts = navigation.main.filter((item) => !['dashboard', 'missions.index', 'leaderboard'].includes(item.key));

    return (
        <AppLayout breadcrumbs={[{ title: t('dashboard.title'), href: route('dashboard') }]}>
            <Head title={t('dashboard.title')} />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader title={t('dashboard.welcome', { name: auth.user.name })} />

                <div className="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
                    {gamification && (
                        <Card className="col-span-2 gap-0 lg:col-span-1">
                            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                                <CardTitle className="text-muted-foreground text-sm font-medium">{t('dashboard.level')}</CardTitle>
                                <Sparkles className="text-muted-foreground size-4" aria-hidden />
                            </CardHeader>
                            <CardContent className="space-y-2">
                                <div className="flex items-baseline justify-between gap-2">
                                    <span className="text-2xl font-bold">{t('gamification.level', { level: gamification.level })}</span>
                                    <span className="text-muted-foreground text-sm tabular-nums">
                                        {t('gamification.xp', { xp: formatNumber(gamification.xp, locale) })}
                                    </span>
                                </div>
                                <div
                                    className="bg-muted h-2 overflow-hidden rounded-full"
                                    role="progressbar"
                                    aria-label={t('dashboard.level')}
                                    aria-valuemin={0}
                                    aria-valuemax={100}
                                    aria-valuenow={Math.round(gamification.progress * 100)}
                                >
                                    <div
                                        className="bg-primary h-full rounded-full transition-[width]"
                                        style={{ width: `${gamification.progress * 100}%` }}
                                    />
                                </div>
                                <p className="text-muted-foreground text-xs">
                                    {gamification.next_level_xp === null
                                        ? t('gamification.max_level')
                                        : t('gamification.to_next', {
                                              xp: gamification.next_level_xp - gamification.xp,
                                              level: gamification.level + 1,
                                          })}
                                </p>
                            </CardContent>
                        </Card>
                    )}
                    <StatsCard title={t('dashboard.completed')} value={`${stats.completed} / ${stats.missions}`} icon={CheckCircle2} />
                    <StatsCard title={t('dashboard.available')} value={stats.available} icon={Target} />
                </div>

                {shortcuts.length > 0 && (
                    <section className="space-y-3">
                        <h2 className="font-semibold">{t('dashboard.explore')}</h2>
                        <div className="grid grid-cols-2 gap-3 lg:grid-cols-3">
                            {shortcuts.map((item) => {
                                const Icon = namedIcon(item.icon);

                                return (
                                    <Link
                                        key={item.key}
                                        href={item.url}
                                        prefetch
                                        className="hover:border-primary/50 focus-visible:ring-ring flex min-w-0 items-center gap-3 rounded-lg border p-3 transition-colors focus-visible:ring-2 focus-visible:outline-none sm:p-4"
                                    >
                                        <span className="bg-primary/10 text-primary flex size-10 shrink-0 items-center justify-center rounded-lg">
                                            <Icon className="size-5" aria-hidden />
                                        </span>
                                        <span className="truncate font-medium">{item.title}</span>
                                    </Link>
                                );
                            })}
                        </div>
                    </section>
                )}

                <div className="grid gap-6 lg:grid-cols-3">
                    <section className="space-y-3 lg:col-span-2">
                        <div className="flex items-center justify-between">
                            <h2 className="font-semibold">{t('dashboard.next')}</h2>
                            {modes.platform && (
                                <Button variant="link" size="sm" asChild>
                                    <Link href={route('missions.index')}>{t('dashboard.see_all')}</Link>
                                </Button>
                            )}
                        </div>
                        {next.length > 0 ? (
                            <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                                {next.map((mission) => (
                                    <MissionCard key={mission.id} mission={mission} />
                                ))}
                            </div>
                        ) : (
                            <EmptyState icon={PartyPopper} title={stats.missions > 0 ? t('dashboard.all_done') : t('missions.empty_all')} />
                        )}

                        <h2 className="pt-3 font-semibold">{t('dashboard.activity')}</h2>
                        {activity.length > 0 ? (
                            <Card className="divide-y py-0">
                                {activity.map((item) => (
                                    <Link
                                        key={item.id}
                                        href={route('missions.show', item.mission.slug)}
                                        className="hover:bg-accent/50 flex items-center gap-3 px-4 py-3 text-sm first:rounded-t-lg last:rounded-b-lg"
                                    >
                                        {item.passed ? (
                                            <CheckCircle2 className="text-success size-4 shrink-0" aria-label={t('missions.status.completed')} />
                                        ) : (
                                            <XCircle className="text-destructive size-4 shrink-0" aria-label={t('missions.status.failed')} />
                                        )}
                                        <span className="min-w-0 flex-1 truncate font-medium">{item.mission.title}</span>
                                        {item.score !== null && <span className="text-muted-foreground tabular-nums">{item.score}%</span>}
                                        <span className="text-muted-foreground hidden text-xs sm:inline">
                                            {formatRelative(item.created_at, locale)}
                                        </span>
                                    </Link>
                                ))}
                            </Card>
                        ) : (
                            <EmptyState icon={History} title={t('dashboard.no_activity')} />
                        )}
                    </section>

                    <aside className="space-y-6">
                        {gamification && (
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">{t('gamification.badges')}</CardTitle>
                                </CardHeader>
                                <CardContent>
                                    {badges.length > 0 ? (
                                        <ul className="grid grid-cols-3 gap-3">
                                            {badges.map((badge) => {
                                                const Icon = namedIcon(badge.icon, Award);

                                                return (
                                                    <li key={badge.slug} className="flex flex-col items-center gap-1 text-center">
                                                        <span className="bg-primary/10 text-primary flex size-12 items-center justify-center rounded-full">
                                                            <Icon className="size-6" aria-hidden />
                                                        </span>
                                                        <span className="text-xs leading-tight">{badge.name}</span>
                                                    </li>
                                                );
                                            })}
                                        </ul>
                                    ) : (
                                        <p className="text-muted-foreground text-sm">{t('gamification.no_badges')}</p>
                                    )}
                                </CardContent>
                            </Card>
                        )}

                        {modes.leaderboard && (
                            <Card>
                                <CardHeader className="flex flex-row items-center justify-between space-y-0">
                                    <CardTitle className="text-base">{t('dashboard.top_players')}</CardTitle>
                                    <Button variant="link" size="sm" className="h-auto p-0" asChild>
                                        <Link href={route('leaderboard')}>{t('dashboard.see_all')}</Link>
                                    </Button>
                                </CardHeader>
                                <CardContent>
                                    {leaderboard.length > 0 ? (
                                        <ol className="space-y-2 text-sm">
                                            {leaderboard.map((entry) => (
                                                <li key={entry.user_id} className="flex items-center gap-3">
                                                    <span className="text-muted-foreground w-5 tabular-nums">{entry.rank}</span>
                                                    <span
                                                        className={
                                                            entry.user_id === auth.user.id ? 'flex-1 truncate font-semibold' : 'flex-1 truncate'
                                                        }
                                                    >
                                                        {entry.name}
                                                    </span>
                                                    <span className="text-muted-foreground tabular-nums">{formatNumber(entry.xp, locale)}</span>
                                                </li>
                                            ))}
                                        </ol>
                                    ) : (
                                        <p className="text-muted-foreground text-sm">{t('leaderboard.empty')}</p>
                                    )}
                                </CardContent>
                            </Card>
                        )}
                    </aside>
                </div>
            </div>
        </AppLayout>
    );
}
