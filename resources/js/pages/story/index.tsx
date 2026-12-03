import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useTrans } from '@/hooks/use-trans';
import AppLayout from '@/layouts/app-layout';
import { type MediaFile } from '@/types/engine';
import { Head, Link } from '@inertiajs/react';
import { BookOpen, CheckCircle2, Sparkles } from 'lucide-react';

interface StoryCard {
    slug: string;
    title: string | null;
    description: string | null;
    cover: MediaFile | null;
    chapters: number;
    xp_reward: number;
    started: boolean;
    completed: boolean;
}

export default function StoryIndex({ stories }: { stories: StoryCard[] }) {
    const { t } = useTrans();

    return (
        <AppLayout breadcrumbs={[{ title: t('story.title'), href: route('story.index') }]}>
            <Head title={t('story.title')} />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader title={t('story.title')} description={t('story.description')} />

                {stories.length > 0 ? (
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        {stories.map((story) => (
                            <Card key={story.slug} className="flex flex-col overflow-hidden py-0">
                                <div className="from-primary/25 via-primary/10 to-secondary/20 relative aspect-video bg-gradient-to-br">
                                    {story.cover ? (
                                        <img src={story.cover.url} alt={story.cover.alt} loading="lazy" className="size-full object-cover" />
                                    ) : (
                                        <BookOpen className="text-primary/60 absolute inset-0 m-auto size-12" aria-hidden />
                                    )}
                                    {story.completed && (
                                        <Badge className="bg-success text-success-foreground absolute end-3 top-3 gap-1">
                                            <CheckCircle2 className="size-3" /> {t('story.completed')}
                                        </Badge>
                                    )}
                                </div>
                                <div className="flex flex-1 flex-col gap-3 p-4">
                                    <h2 className="font-semibold">{story.title}</h2>
                                    {story.description && <p className="text-muted-foreground line-clamp-3 text-sm">{story.description}</p>}
                                    <div className="text-muted-foreground mt-auto flex flex-wrap gap-3 text-xs">
                                        {story.chapters > 0 && <span>{t('story.chapters', { count: story.chapters })}</span>}
                                        {story.xp_reward > 0 && (
                                            <span className="inline-flex items-center gap-1">
                                                <Sparkles className="size-3" aria-hidden /> {t('missions.xp_reward', { xp: story.xp_reward })}
                                            </span>
                                        )}
                                    </div>
                                    <Button asChild className="w-full">
                                        <Link href={route('story.show', story.slug)}>
                                            {story.completed ? t('story.replay') : story.started ? t('story.resume') : t('story.start')}
                                        </Link>
                                    </Button>
                                </div>
                            </Card>
                        ))}
                    </div>
                ) : (
                    <EmptyState icon={BookOpen} title={t('story.empty')} />
                )}
            </div>
        </AppLayout>
    );
}
