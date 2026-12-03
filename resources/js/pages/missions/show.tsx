import { ContentBlocks } from '@/components/content/content-blocks';
import { MissionMeta } from '@/components/missions/mission-meta';
import { MissionPlayer } from '@/components/missions/mission-player';
import { SaveOfflineButton } from '@/components/offline/save-offline-button';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import { useTrans } from '@/hooks/use-trans';
import AppLayout from '@/layouts/app-layout';
import { type SharedData } from '@/types';
import { type ContentBlock, type Mission } from '@/types/engine';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, Circle, Lock, Trophy } from 'lucide-react';

interface MissionShowProps {
    mission: Mission;
    requirements: { slug: string; title: string | null; completed: boolean }[];
    article: { slug: string; title: string | null; blocks: ContentBlock[] } | null;
}

export default function MissionShow({ mission, requirements, article }: MissionShowProps) {
    const { t } = useTrans();
    const { modes } = usePage<SharedData>().props;
    const completed = mission.progress?.status === 'completed';

    return (
        <AppLayout
            breadcrumbs={[
                ...(modes.platform ? [{ title: t('missions.title'), href: route('missions.index') }] : []),
                { title: mission.title ?? '', href: route('missions.show', mission.slug) },
            ]}
        >
            <Head title={mission.title ?? t('missions.title')} />

            <div className="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6 p-4 md:p-6">
                {modes.platform && (
                    <Button variant="ghost" size="sm" className="-ms-2 w-fit" asChild>
                        <Link href={route('missions.index')}>
                            <ArrowLeft className="rtl:-scale-x-100" /> {t('missions.back')}
                        </Link>
                    </Button>
                )}

                <header className="space-y-3">
                    <MissionMeta mission={mission} />
                    <h1 className="text-2xl font-semibold tracking-tight md:text-3xl">{mission.title}</h1>
                    {mission.description && <p className="text-muted-foreground">{mission.description}</p>}
                    {!mission.locked && !completed && <SaveOfflineButton title={mission.title ?? ''} kind="mission" content={{ mission, article }} />}
                    {mission.progress && (mission.progress.attempts > 0 || mission.progress.best_score !== null) && (
                        <p className="text-muted-foreground flex flex-wrap gap-x-4 text-sm">
                            <span>{t('missions.attempts', { count: mission.progress.attempts })}</span>
                            {mission.progress.best_score !== null && <span>{t('missions.best_score', { score: mission.progress.best_score })}</span>}
                        </p>
                    )}
                </header>

                {mission.instructions && (
                    <p className="bg-muted/50 rounded-lg border p-4 leading-relaxed whitespace-pre-line">{mission.instructions}</p>
                )}

                {mission.locked ? (
                    <Alert>
                        <Lock className="size-4" />
                        <AlertTitle>{t('missions.locked')}</AlertTitle>
                        <AlertDescription>
                            <p className="mb-2">{t('missions.requirements')}</p>
                            <ul className="space-y-1">
                                {requirements.map((requirement) => (
                                    <li key={requirement.slug} className="flex items-center gap-2">
                                        {requirement.completed ? (
                                            <CheckCircle2 className="text-success size-4" aria-label={t('missions.status.completed')} />
                                        ) : (
                                            <Circle className="text-muted-foreground size-4" aria-hidden />
                                        )}
                                        <Link
                                            href={route('missions.show', requirement.slug)}
                                            className="font-medium underline-offset-4 hover:underline"
                                        >
                                            {requirement.title}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </AlertDescription>
                    </Alert>
                ) : (
                    <>
                        {article && (
                            <Card>
                                <CardContent className="space-y-4 pt-6">
                                    <p className="text-muted-foreground text-sm">{t('missions.read_article')}</p>
                                    <Separator />
                                    {article.title && <h2 className="text-xl font-semibold">{article.title}</h2>}
                                    <ContentBlocks blocks={article.blocks} />
                                </CardContent>
                            </Card>
                        )}

                        {completed ? (
                            <Alert className="border-success/40 bg-success/5">
                                <Trophy className="!text-success size-4" />
                                <AlertTitle>{t('missions.completed_banner')}</AlertTitle>
                            </Alert>
                        ) : (
                            <MissionPlayer mission={mission} />
                        )}
                    </>
                )}
            </div>
        </AppLayout>
    );
}
