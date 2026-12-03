import { Button } from '@/components/ui/button';
import { useTrans } from '@/hooks/use-trans';
import { CheckCircle2, ExternalLink } from 'lucide-react';
import { type PlayerProps } from './types';

/**
 * Reading, exploration, external and other "do it, then confirm" missions.
 * An interactive module can replace this player for its type (see mission-player.tsx).
 */
export function AcknowledgePlayer({ mission, processing, submit }: PlayerProps) {
    const { t } = useTrans();
    const url = typeof mission.config?.url === 'string' && /^https?:\/\//i.test(mission.config.url) ? mission.config.url : null;

    return (
        <div className="flex flex-wrap items-center gap-2">
            {url && (
                <Button variant="outline" asChild>
                    <a href={url} target="_blank" rel="noopener noreferrer">
                        <ExternalLink /> {t('missions.open_link')}
                    </a>
                </Button>
            )}
            <Button onClick={() => submit({})} disabled={processing}>
                <CheckCircle2 /> {processing ? t('missions.submitting') : t('missions.acknowledge')}
            </Button>
        </div>
    );
}
