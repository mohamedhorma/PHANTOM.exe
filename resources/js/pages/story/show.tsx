import { MissionMeta } from '@/components/missions/mission-meta';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useTrans } from '@/hooks/use-trans';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { type MediaFile, type Mission } from '@/types/engine';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, ChevronsDown, Flag, Lock, RotateCcw } from 'lucide-react';
import { AnimatePresence, domAnimation, LazyMotion, m, useReducedMotion } from 'motion/react';
import { useEffect, useRef, useState } from 'react';

interface Character {
    slug: string;
    name: string | null;
    color: string | null;
    avatar: MediaFile | null;
}

interface Scene {
    key: string;
    title: string | null;
    chapter_id: number | null;
    background: MediaFile | null;
    transition: 'fade' | 'slide' | 'zoom' | 'none';
    lines: { text: string; character: Character | null }[];
    choices: { id: string; label: string | null }[];
    is_ending: boolean;
    open: boolean;
    mission: Mission | null;
}

interface StoryShowProps {
    story: { slug: string; title: string | null; description: string | null; xp_reward: number; completed: boolean };
    chapters: { id: number; title: string | null }[];
    scene: Scene;
    step: number;
}

function useSceneVariants(transition: Scene['transition'], rtl: boolean) {
    const reduce = useReducedMotion();
    const shift = rtl ? -40 : 40;

    if (reduce || transition === 'none') return { initial: { opacity: 1 }, animate: { opacity: 1 }, exit: { opacity: 1 } };
    if (transition === 'slide') return { initial: { opacity: 0, x: shift }, animate: { opacity: 1, x: 0 }, exit: { opacity: 0, x: -shift } };
    if (transition === 'zoom') return { initial: { opacity: 0, scale: 0.96 }, animate: { opacity: 1, scale: 1 }, exit: { opacity: 0, scale: 1.02 } };

    return { initial: { opacity: 0 }, animate: { opacity: 1 }, exit: { opacity: 0 } };
}

function Speaker({ character }: { character: Character }) {
    const initial = (character.name ?? '?').trim().charAt(0).toUpperCase();

    return character.avatar ? (
        <img src={character.avatar.url} alt="" className="size-10 shrink-0 rounded-full border object-cover" />
    ) : (
        <span
            className="bg-primary text-primary-foreground flex size-10 shrink-0 items-center justify-center rounded-full font-semibold"
            style={character.color ? { backgroundColor: character.color } : undefined}
            aria-hidden
        >
            {initial}
        </span>
    );
}

function SceneView({ story, scene }: { story: StoryShowProps['story']; scene: Scene }) {
    const { t } = useTrans();
    const [visible, setVisible] = useState(Math.min(1, scene.lines.length));
    const [busy, setBusy] = useState(false);
    const endRef = useRef<HTMLDivElement>(null);
    const allShown = visible >= scene.lines.length;

    useEffect(() => {
        endRef.current?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }, [visible]);

    const choose = (choice: string) =>
        router.post(
            route('story.choose', story.slug),
            { scene: scene.key, choice },
            { preserveScroll: true, onStart: () => setBusy(true), onFinish: () => setBusy(false) },
        );

    const restart = () => router.post(route('story.restart', story.slug), {}, { onStart: () => setBusy(true), onFinish: () => setBusy(false) });

    return (
        <div className="space-y-4">
            {scene.title && <h2 className="text-lg font-semibold">{scene.title}</h2>}

            <ol className="space-y-3" aria-live="polite">
                {scene.lines.slice(0, visible).map((line, index) =>
                    line.character ? (
                        <m.li key={index} initial={{ opacity: 0, y: 8 }} animate={{ opacity: 1, y: 0 }} className="flex items-start gap-3">
                            <Speaker character={line.character} />
                            <div className="bg-muted max-w-prose rounded-2xl rounded-ss-sm px-4 py-2">
                                <p className="text-sm font-semibold" style={line.character.color ? { color: line.character.color } : undefined}>
                                    {line.character.name}
                                </p>
                                <p className="leading-relaxed">{line.text}</p>
                            </div>
                        </m.li>
                    ) : (
                        <m.li
                            key={index}
                            initial={{ opacity: 0 }}
                            animate={{ opacity: 1 }}
                            className="text-muted-foreground px-2 text-center leading-relaxed italic"
                        >
                            {line.text}
                        </m.li>
                    ),
                )}
            </ol>

            <div ref={endRef} className="flex flex-wrap gap-2 pt-2">
                {!allShown ? (
                    <>
                        <Button onClick={() => setVisible((count) => count + 1)} autoFocus>
                            {t('story.next_line')}
                        </Button>
                        <Button variant="ghost" onClick={() => setVisible(scene.lines.length)}>
                            <ChevronsDown /> {t('story.skip')}
                        </Button>
                    </>
                ) : scene.is_ending ? (
                    <div className="flex w-full flex-col items-center gap-3 py-4 text-center">
                        <Flag className="text-primary size-8" aria-hidden />
                        <p className="text-xl font-semibold">{t('story.the_end')}</p>
                        <div className="flex flex-wrap justify-center gap-2">
                            <Button onClick={restart} disabled={busy}>
                                <RotateCcw /> {t('story.replay')}
                            </Button>
                            <Button variant="outline" asChild>
                                <Link href={route('story.index')}>{t('story.back')}</Link>
                            </Button>
                        </div>
                    </div>
                ) : !scene.open && scene.mission ? (
                    <Card className="w-full gap-3 p-4">
                        <p className="flex items-center gap-2 text-sm font-medium">
                            <Lock className="size-4" aria-hidden /> {t('story.mission_gate')}
                        </p>
                        <div className="space-y-2">
                            <p className="font-semibold">{scene.mission.title}</p>
                            <MissionMeta mission={scene.mission} />
                        </div>
                        <Button asChild className="w-fit">
                            <Link href={route('missions.show', scene.mission.slug)}>{t('story.open_mission')}</Link>
                        </Button>
                    </Card>
                ) : (
                    <div className="grid w-full gap-2 sm:grid-cols-2">
                        {scene.choices.map((choice, index) => (
                            <Button
                                key={choice.id}
                                variant={scene.choices.length === 1 ? 'default' : 'outline'}
                                className="h-auto min-h-10 justify-start py-2 text-start whitespace-normal"
                                onClick={() => choose(choice.id)}
                                disabled={busy}
                                autoFocus={index === 0}
                            >
                                {choice.label ?? t('story.continue')}
                            </Button>
                        ))}
                    </div>
                )}
            </div>
        </div>
    );
}

export default function StoryShow({ story, chapters, scene, step }: StoryShowProps) {
    const { t, isRtl } = useTrans();
    const variants = useSceneVariants(scene.transition, isRtl);

    return (
        <AppLayout
            breadcrumbs={[
                { title: t('story.title'), href: route('story.index') },
                { title: story.title ?? '', href: route('story.show', story.slug) },
            ]}
        >
            <Head title={story.title ?? t('story.title')} />

            <div className="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <Button variant="ghost" size="sm" className="-ms-2" asChild>
                        <Link href={route('story.index')}>
                            <ArrowLeft className="rtl:-scale-x-100" /> {t('story.back')}
                        </Link>
                    </Button>
                    <span className="text-muted-foreground text-xs">{t('story.step', { step })}</span>
                </div>

                <h1 className="text-2xl font-semibold tracking-tight">{story.title}</h1>

                {chapters.length > 1 && (
                    <ol className="flex gap-1" aria-label={t('story.title')}>
                        {chapters.map((chapter) => (
                            <li
                                key={chapter.id}
                                title={chapter.title ?? undefined}
                                aria-current={chapter.id === scene.chapter_id ? 'step' : undefined}
                                className={cn('h-1.5 flex-1 rounded-full', chapter.id === scene.chapter_id ? 'bg-primary' : 'bg-muted')}
                            />
                        ))}
                    </ol>
                )}

                {/* LazyMotion + m: only the small DOM animation feature set is bundled. */}
                <LazyMotion features={domAnimation} strict>
                    <Card className="overflow-hidden py-0">
                        <AnimatePresence mode="wait" initial={false}>
                            <m.div key={scene.key} {...variants} transition={{ duration: 0.3, ease: 'easeOut' }}>
                                <div className="from-primary/20 via-accent to-secondary/20 relative aspect-[21/9] bg-gradient-to-br">
                                    {scene.background && (
                                        <img src={scene.background.url} alt={scene.background.alt} className="size-full object-cover" />
                                    )}
                                    {chapters.find((chapter) => chapter.id === scene.chapter_id)?.title && (
                                        <span className="bg-background/80 absolute start-3 bottom-3 rounded-full px-3 py-1 text-xs font-medium backdrop-blur">
                                            {chapters.find((chapter) => chapter.id === scene.chapter_id)?.title}
                                        </span>
                                    )}
                                </div>
                                <div className="p-4 md:p-6">
                                    <SceneView key={scene.key} story={story} scene={scene} />
                                </div>
                            </m.div>
                        </AnimatePresence>
                    </Card>
                </LazyMotion>
            </div>
        </AppLayout>
    );
}
