import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { StatsCard } from '@/components/stats-card';
import { Card } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useTrans } from '@/hooks/use-trans';
import AppLayout from '@/layouts/app-layout';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { type LeaderboardEntry } from '@/types/engine';
import { Head, usePage } from '@inertiajs/react';
import { Medal, Sparkles, Trophy } from 'lucide-react';

interface LeaderboardProps {
    entries: LeaderboardEntry[];
    me: { rank: number | null; level: number; xp: number };
}

const podium = ['text-amber-500', 'text-slate-400', 'text-orange-700'];

export default function Leaderboard({ entries, me }: LeaderboardProps) {
    const { t, locale } = useTrans();
    const { auth } = usePage<SharedData>().props;

    return (
        <AppLayout breadcrumbs={[{ title: t('leaderboard.title'), href: route('leaderboard') }]}>
            <Head title={t('leaderboard.title')} />

            <div className="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader title={t('leaderboard.title')} description={t('leaderboard.description')} />

                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4">
                    <StatsCard
                        title={t('leaderboard.your_rank')}
                        value={me.rank ? `#${me.rank}` : '—'}
                        icon={Trophy}
                        description={me.rank ? undefined : t('leaderboard.unranked')}
                        className="col-span-2 sm:col-span-1"
                    />
                    <StatsCard title={t('leaderboard.level')} value={me.level} icon={Medal} />
                    <StatsCard title={t('leaderboard.xp')} value={formatNumber(me.xp, locale)} icon={Sparkles} />
                </div>

                {entries.length > 0 ? (
                    <Card className="overflow-hidden py-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead className="w-16">{t('leaderboard.rank')}</TableHead>
                                    <TableHead>{t('leaderboard.player')}</TableHead>
                                    <TableHead className="text-end">{t('leaderboard.level')}</TableHead>
                                    <TableHead className="text-end">{t('leaderboard.xp')}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {entries.map((entry) => {
                                    const isMe = entry.user_id === auth.user.id;

                                    return (
                                        <TableRow key={entry.user_id} className={cn(isMe && 'bg-primary/5')} aria-current={isMe ? 'true' : undefined}>
                                            <TableCell className="font-medium tabular-nums">
                                                {entry.rank <= 3 ? (
                                                    <Trophy className={cn('size-4', podium[entry.rank - 1])} aria-label={`#${entry.rank}`} />
                                                ) : (
                                                    entry.rank
                                                )}
                                            </TableCell>
                                            <TableCell className={cn(isMe && 'font-semibold')}>
                                                {entry.name}
                                                {isMe && <span className="text-muted-foreground ms-2 text-xs">({t('leaderboard.you')})</span>}
                                            </TableCell>
                                            <TableCell className="text-end tabular-nums">{entry.level}</TableCell>
                                            <TableCell className="text-end tabular-nums">{formatNumber(entry.xp, locale)}</TableCell>
                                        </TableRow>
                                    );
                                })}
                            </TableBody>
                        </Table>
                    </Card>
                ) : (
                    <EmptyState icon={Trophy} title={t('leaderboard.empty')} />
                )}
            </div>
        </AppLayout>
    );
}
