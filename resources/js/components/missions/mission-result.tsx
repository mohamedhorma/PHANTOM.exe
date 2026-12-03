import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import { type MissionResult as Result } from '@/types';
import { Award, CheckCircle2, XCircle } from 'lucide-react';

/** Outcome of the last submission, as returned by the engine. */
export function MissionResult({ result }: { result: Result }) {
    const { t } = useTrans();
    const reason = typeof result.feedback.reason === 'string' ? result.feedback.reason : null;
    const correct = result.feedback.correct as number | undefined;
    const total = result.feedback.total as number | undefined;

    return (
        <Alert className={cn(result.passed ? 'border-success/40 bg-success/5' : 'border-destructive/40 bg-destructive/5')} aria-live="polite">
            {result.passed ? <CheckCircle2 className="!text-success size-4" /> : <XCircle className="!text-destructive size-4" />}
            <AlertTitle>{result.passed ? t('missions.result_passed') : t('missions.result_failed')}</AlertTitle>
            <AlertDescription className="flex flex-wrap gap-x-4 gap-y-1">
                {reason && <span>{t(`missions.reason_${reason}`)}</span>}
                {correct !== undefined && total !== undefined && <span>{t('missions.result_correct', { correct, total })}</span>}
                {result.score !== null && correct === undefined && <span>{t('missions.result_score', { score: result.score })}</span>}
                {result.xp_awarded > 0 && <span className="text-primary font-semibold">{t('missions.result_xp', { xp: result.xp_awarded })}</span>}
                {result.badges.map((badge) => (
                    <span key={badge.slug} className="inline-flex items-center gap-1 font-medium">
                        <Award className="size-4" aria-hidden /> {t('missions.result_badge', { name: badge.name })}
                    </span>
                ))}
            </AlertDescription>
        </Alert>
    );
}
