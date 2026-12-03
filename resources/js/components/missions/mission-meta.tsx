import { Badge } from '@/components/ui/badge';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import { type Mission, type MissionStatus } from '@/types/engine';
import { CheckCircle2, Clock, Lock, Sparkles } from 'lucide-react';

export function missionStatus(mission: Pick<Mission, 'locked' | 'progress'>): MissionStatus {
    if (mission.progress?.status === 'completed') return 'completed';

    return mission.locked ? 'locked' : 'available';
}

const difficultyTone: Record<string, string> = {
    easy: 'bg-success/15 text-success',
    medium: 'bg-amber-500/15 text-amber-800 dark:text-amber-300',
    hard: 'bg-destructive/15 text-destructive',
};

/** Type, difficulty, reward and time limit as compact badges. */
export function MissionMeta({ mission, className }: { mission: Mission; className?: string }) {
    const { t } = useTrans();

    return (
        <div className={cn('flex flex-wrap items-center gap-1.5', className)}>
            <Badge variant="secondary">{t(`missions.types.${mission.type}`)}</Badge>
            <Badge variant="outline" className={cn('border-transparent', difficultyTone[mission.difficulty])}>
                {t(`missions.difficulty.${mission.difficulty}`)}
            </Badge>
            {mission.xp_reward > 0 && (
                <Badge variant="outline" className="gap-1">
                    <Sparkles className="size-3" aria-hidden />
                    {t('missions.xp_reward', { xp: mission.xp_reward })}
                </Badge>
            )}
            {mission.time_limit_seconds ? (
                <Badge variant="outline" className="gap-1">
                    <Clock className="size-3" aria-hidden />
                    {t('missions.time_limit', { minutes: Math.ceil(mission.time_limit_seconds / 60) })}
                </Badge>
            ) : null}
        </div>
    );
}

export function MissionStatusBadge({ status }: { status: MissionStatus }) {
    const { t } = useTrans();

    if (status === 'completed') {
        return (
            <span className="text-success inline-flex items-center gap-1 text-xs font-medium">
                <CheckCircle2 className="size-4" aria-hidden /> {t('missions.status.completed')}
            </span>
        );
    }

    if (status === 'locked') {
        return (
            <span className="text-muted-foreground inline-flex items-center gap-1 text-xs font-medium">
                <Lock className="size-4" aria-hidden /> {t('missions.status.locked')}
            </span>
        );
    }

    return null;
}
