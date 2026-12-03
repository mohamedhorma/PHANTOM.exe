import { namedIcon } from '@/components/named-icon';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useTrans } from '@/hooks/use-trans';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { type Difficulty, type MediaFile, type MissionType } from '@/types/engine';
import { Head, Link } from '@inertiajs/react';
import { CheckCircle2, Info, Lock, MapPin, MousePointerClick, Sparkles } from 'lucide-react';
import { useState } from 'react';

type LocationState = 'available' | 'completed' | 'locked' | 'info';

interface MapLocation {
    slug: string;
    name: string | null;
    description: string | null;
    x: number;
    y: number;
    zone: [number, number][] | null;
    icon: string | null;
    state: LocationState;
    mission: { slug: string; title: string | null; type: MissionType; difficulty: Difficulty; xp_reward: number } | null;
}

interface MapShowProps {
    map: { slug: string; title: string | null; description: string | null; background: MediaFile | null; width: number; height: number };
    locations: MapLocation[];
    progress: { completed: number; total: number };
}

const markerTone: Record<LocationState, string> = {
    available: 'bg-primary text-primary-foreground ring-primary/30',
    completed: 'bg-success text-success-foreground ring-success/30',
    locked: 'bg-muted text-muted-foreground ring-border',
    info: 'bg-background text-foreground ring-border',
};

const zoneTone: Record<LocationState, string> = {
    available: 'fill-primary/15 stroke-primary/60',
    completed: 'fill-success/15 stroke-success/60',
    locked: 'fill-muted-foreground/10 stroke-muted-foreground/40',
    info: 'fill-foreground/5 stroke-foreground/30',
};

const stateIcon = { available: Sparkles, completed: CheckCircle2, locked: Lock, info: Info };

/** Decorative backdrop used when the map has no background image. */
function DefaultBackdrop() {
    return (
        <svg className="text-primary absolute inset-0 size-full" aria-hidden preserveAspectRatio="none">
            <defs>
                <pattern id="map-grid" width="40" height="40" patternUnits="userSpaceOnUse">
                    <path d="M 40 0 L 0 0 0 40" fill="none" stroke="currentColor" strokeOpacity="0.12" />
                </pattern>
                <radialGradient id="map-glow">
                    <stop offset="0%" stopColor="currentColor" stopOpacity="0.18" />
                    <stop offset="100%" stopColor="currentColor" stopOpacity="0" />
                </radialGradient>
            </defs>
            <rect width="100%" height="100%" fill="url(#map-grid)" />
            <ellipse cx="30%" cy="40%" rx="30%" ry="35%" fill="url(#map-glow)" />
            <ellipse cx="72%" cy="65%" rx="28%" ry="30%" fill="url(#map-glow)" />
        </svg>
    );
}

export default function MapShow({ map, locations, progress }: MapShowProps) {
    const { t } = useTrans();
    const [selected, setSelected] = useState<string | null>(null);
    const current = locations.find((location) => location.slug === selected) ?? null;
    const percent = progress.total > 0 ? Math.round((progress.completed / progress.total) * 100) : 0;

    return (
        <AppLayout
            breadcrumbs={[
                { title: t('map.title'), href: route('map.index') },
                { title: map.title ?? '', href: route('map.show', map.slug) },
            ]}
        >
            <Head title={map.title ?? t('map.title')} />

            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader title={map.title ?? t('map.title')} description={map.description} />

                {progress.total > 0 && (
                    <div className="flex items-center gap-3">
                        <div
                            className="bg-muted h-2 flex-1 overflow-hidden rounded-full"
                            role="progressbar"
                            aria-label={t('map.progress', progress)}
                            aria-valuemin={0}
                            aria-valuemax={100}
                            aria-valuenow={percent}
                        >
                            <div className="bg-success h-full rounded-full" style={{ width: `${percent}%` }} />
                        </div>
                        <span className="text-muted-foreground text-sm tabular-nums">{t('map.progress', progress)}</span>
                    </div>
                )}

                <div className="grid gap-4 lg:grid-cols-[1fr_20rem]">
                    {/* Positions are percentages, so the map scales with the screen. The map itself is
                        always laid out left-to-right: coordinates do not flip in RTL. */}
                    <div
                        dir="ltr"
                        className="bg-muted/40 relative w-full overflow-hidden rounded-xl border"
                        style={{ aspectRatio: `${map.width} / ${map.height}` }}
                    >
                        {map.background ? (
                            <img src={map.background.url} alt={map.background.alt} className="absolute inset-0 size-full object-cover" />
                        ) : (
                            <DefaultBackdrop />
                        )}

                        <svg className="absolute inset-0 size-full" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden>
                            {locations
                                .filter((location) => location.zone)
                                .map((location) => (
                                    <polygon
                                        key={location.slug}
                                        points={location.zone!.map(([x, y]) => `${x},${y}`).join(' ')}
                                        vectorEffect="non-scaling-stroke"
                                        strokeWidth={location.slug === selected ? 3 : 1.5}
                                        className={cn('cursor-pointer transition-[stroke-width]', zoneTone[location.state])}
                                        onClick={() => setSelected(location.slug)}
                                    />
                                ))}
                        </svg>

                        {locations.map((location) => {
                            const Icon = namedIcon(location.icon, location.state === 'locked' ? Lock : MapPin);

                            return (
                                <button
                                    key={location.slug}
                                    type="button"
                                    onClick={() => setSelected(location.slug)}
                                    aria-pressed={location.slug === selected}
                                    aria-label={`${location.name} — ${t(`map.states.${location.state}`)}`}
                                    title={location.name ?? undefined}
                                    className={cn(
                                        'focus-visible:ring-ring absolute flex size-9 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full shadow-md ring-4 transition-transform hover:scale-110 focus-visible:ring-offset-2 focus-visible:outline-none sm:size-10',
                                        markerTone[location.state],
                                        location.slug === selected && 'scale-110 ring-offset-2',
                                    )}
                                    style={{ left: `${location.x}%`, top: `${location.y}%` }}
                                >
                                    <Icon className="size-4 sm:size-5" aria-hidden />
                                </button>
                            );
                        })}
                    </div>

                    <aside className="space-y-4">
                        <Card className="gap-3 p-4" aria-live="polite">
                            {current ? (
                                <>
                                    <div className="flex items-start justify-between gap-2">
                                        <h2 className="font-semibold">{current.name}</h2>
                                        <Badge variant="secondary">{t(`map.states.${current.state}`)}</Badge>
                                    </div>
                                    {current.description && <p className="text-muted-foreground text-sm leading-relaxed">{current.description}</p>}
                                    {current.mission && (
                                        <div className="space-y-3 border-t pt-3">
                                            <p className="text-sm font-medium">{current.mission.title}</p>
                                            <div className="flex flex-wrap gap-1.5">
                                                <Badge variant="outline">{t(`missions.types.${current.mission.type}`)}</Badge>
                                                <Badge variant="outline">{t(`missions.difficulty.${current.mission.difficulty}`)}</Badge>
                                                {current.mission.xp_reward > 0 && (
                                                    <Badge variant="outline">{t('missions.xp_reward', { xp: current.mission.xp_reward })}</Badge>
                                                )}
                                            </div>
                                            {current.state === 'locked' ? (
                                                <p className="text-muted-foreground flex items-center gap-2 text-sm">
                                                    <Lock className="size-4" aria-hidden /> {t('map.locked_hint')}
                                                </p>
                                            ) : (
                                                <Button asChild className="w-full">
                                                    <Link href={route('missions.show', current.mission.slug)}>{t('map.play')}</Link>
                                                </Button>
                                            )}
                                        </div>
                                    )}
                                </>
                            ) : (
                                <p className="text-muted-foreground flex items-center gap-2 text-sm">
                                    <MousePointerClick className="size-4" aria-hidden /> {t('map.select')}
                                </p>
                            )}
                        </Card>

                        <Card className="gap-2 p-4">
                            <h2 className="text-sm font-semibold">{t('map.list')}</h2>
                            <ul className="space-y-1">
                                {locations.map((location) => {
                                    const StateIcon = stateIcon[location.state];

                                    return (
                                        <li key={location.slug}>
                                            <button
                                                type="button"
                                                onClick={() => setSelected(location.slug)}
                                                className={cn(
                                                    'hover:bg-accent flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-start text-sm',
                                                    location.slug === selected && 'bg-accent font-medium',
                                                )}
                                            >
                                                <StateIcon
                                                    className={cn(
                                                        'size-4 shrink-0',
                                                        location.state === 'completed' ? 'text-success' : 'text-muted-foreground',
                                                    )}
                                                    aria-label={t(`map.states.${location.state}`)}
                                                />
                                                <span className="truncate">{location.name}</span>
                                            </button>
                                        </li>
                                    );
                                })}
                            </ul>
                        </Card>
                    </aside>
                </div>
            </div>
        </AppLayout>
    );
}
