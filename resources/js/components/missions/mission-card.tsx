import { Card } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import { type Mission } from '@/types/engine';
import { Link } from '@inertiajs/react';
import { MissionMeta, MissionStatusBadge, missionStatus } from './mission-meta';

export function MissionCard({ mission }: { mission: Mission }) {
    const status = missionStatus(mission);

    return (
        <Link href={route('missions.show', mission.slug)} prefetch className="group focus-visible:outline-none">
            <Card
                className={cn(
                    'group-hover:border-primary/50 group-focus-visible:ring-ring flex h-full flex-col gap-3 p-4 transition-colors group-focus-visible:ring-2',
                    // Dimmed background only: text keeps its full contrast.
                    status === 'locked' && 'bg-muted/40 border-dashed',
                )}
            >
                <div className="flex items-start justify-between gap-2">
                    <h2 className="leading-snug font-semibold">{mission.title}</h2>
                    <MissionStatusBadge status={status} />
                </div>
                {mission.description && <p className="text-muted-foreground line-clamp-2 text-sm">{mission.description}</p>}
                <MissionMeta mission={mission} className="mt-auto" />
            </Card>
        </Link>
    );
}
