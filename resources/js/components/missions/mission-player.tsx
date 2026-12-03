import { PendingSubmission } from '@/components/offline/pending-submission';
import { Button } from '@/components/ui/button';
import { useOffline } from '@/hooks/use-offline';
import { useTrans } from '@/hooks/use-trans';
import { formatDuration, uuid } from '@/lib/format';
import { enqueue } from '@/lib/offline/queue';
import { type SharedData } from '@/types';
import { type Mission, type MissionType } from '@/types/engine';
import { router, usePage } from '@inertiajs/react';
import { Timer, WifiOff } from 'lucide-react';
import { type ComponentType, useEffect, useState } from 'react';
import { MissionResult } from './mission-result';
import { AcknowledgePlayer } from './players/acknowledge-player';
import { AnswerPlayer } from './players/answer-player';
import { QuizPlayer } from './players/quiz-player';
import { type PlayerProps, type SubmitData } from './players/types';
import { UploadPlayer } from './players/upload-player';

/**
 * One player per mission type. To support a new kind of mission, register a
 * server evaluator (config/engine.php) and a player here; types without a
 * player use the "do it, then confirm" player.
 */
const players: Partial<Record<MissionType, ComponentType<PlayerProps>>> = {
    quiz: QuizPlayer,
    puzzle: AnswerPlayer,
    upload: UploadPlayer,
};

/** Seconds left on a timed attempt, or null when the timer is not running. */
function useCountdown(mission: Mission): number | null {
    const limit = mission.time_limit_seconds;
    const startedAt = mission.progress?.status === 'in_progress' ? mission.progress.started_at : null;
    const deadline = limit && startedAt ? new Date(startedAt).getTime() + limit * 1000 : null;
    const [now, setNow] = useState(() => Date.now());

    useEffect(() => {
        if (deadline === null) return;

        const id = setInterval(() => setNow(Date.now()), 1000);

        return () => clearInterval(id);
    }, [deadline]);

    return deadline === null ? null : Math.max(0, Math.round((deadline - now) / 1000));
}

export function MissionPlayer({ mission }: { mission: Mission }) {
    const { t } = useTrans();
    const { flash, errors, modes } = usePage<SharedData & { errors: Record<string, string> }>().props;
    const { online, items } = useOffline();
    const [processing, setProcessing] = useState(false);
    const remaining = useCountdown(mission);
    const Player = players[mission.type] ?? AcknowledgePlayer;
    const result = flash.missionResult;

    const timed = !!mission.time_limit_seconds;
    // Timed missions need the server's clock, so they are never answered offline.
    const canQueue = modes.offline_missions && !timed;
    const pending = items.find((item) => item.missionSlug === mission.slug);

    const queue = (data: SubmitData, clientId: string) =>
        enqueue({
            id: clientId,
            missionSlug: mission.slug,
            missionTitle: mission.title ?? mission.slug,
            url: route('missions.submit', mission.slug),
            pageUrl: window.location.pathname,
            data,
        });

    const submit = (data: SubmitData) => {
        const hasFile = Object.values(data).some((value) => value instanceof File);
        // client_id makes a re-sent submission (double click, retry, offline sync) count once.
        const clientId = uuid();

        if (canQueue && !navigator.onLine) {
            void queue(data, clientId);
            return;
        }

        // The connection dropped during the request: keep the answer for later.
        const removeListener = canQueue
            ? router.on('exception', (event) => {
                  event.preventDefault();
                  void queue(data, clientId);
              })
            : () => undefined;

        router.post(
            route('missions.submit', mission.slug),
            { ...data, client_id: clientId },
            {
                preserveScroll: true,
                forceFormData: hasFile,
                onStart: () => setProcessing(true),
                onFinish: () => {
                    removeListener();
                    setProcessing(false);
                },
            },
        );
    };

    const start = () =>
        router.post(
            route('missions.start', mission.slug),
            {},
            { preserveScroll: true, onStart: () => setProcessing(true), onFinish: () => setProcessing(false) },
        );

    const needsStart = timed && (remaining === null || remaining === 0);

    return (
        <div className="space-y-6">
            {result && <MissionResult result={result} />}

            {pending ? (
                <PendingSubmission item={pending} />
            ) : timed && !online ? (
                <p className="bg-muted/50 text-muted-foreground flex items-center gap-2 rounded-lg border p-4 text-sm">
                    <WifiOff className="size-4 shrink-0" aria-hidden /> {t('offline.timed_needs_network')}
                </p>
            ) : needsStart ? (
                <div className="bg-muted/50 flex flex-col items-start gap-3 rounded-lg border p-4">
                    <p className="text-sm">
                        {remaining === 0
                            ? t('missions.time_up')
                            : t('missions.timed', { minutes: Math.ceil((mission.time_limit_seconds ?? 0) / 60) })}
                    </p>
                    <Button onClick={start} disabled={processing}>
                        <Timer /> {t('missions.start')}
                    </Button>
                </div>
            ) : (
                <>
                    {remaining !== null && (
                        <div
                            className="bg-background/95 sticky top-2 z-10 flex w-fit items-center gap-2 rounded-full border px-3 py-1 text-sm font-medium tabular-nums shadow-xs"
                            role="timer"
                            aria-label={t('missions.time_left')}
                        >
                            <Timer className="text-primary size-4" aria-hidden />
                            {formatDuration(remaining)}
                        </div>
                    )}
                    {!online && (
                        <p className="text-muted-foreground flex items-center gap-2 text-sm">
                            <WifiOff className="size-4 shrink-0" aria-hidden />
                            {canQueue ? t('offline.mission_will_sync') : t('offline.mission_needs_network')}
                        </p>
                    )}
                    <Player mission={mission} processing={processing || (!online && !canQueue)} errors={errors} result={result} submit={submit} />
                </>
            )}
        </div>
    );
}
