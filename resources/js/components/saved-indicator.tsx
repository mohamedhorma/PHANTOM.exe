import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import { Check } from 'lucide-react';

/** "Saved" next to a form's button after a successful save; announced to screen readers. */
export function SavedIndicator({ show }: { show: boolean }) {
    const { t } = useTrans();

    return (
        <p
            role="status"
            className={cn('text-muted-foreground flex items-center gap-1 text-sm transition-opacity', show ? 'opacity-100' : 'opacity-0')}
        >
            {show && (
                <>
                    <Check className="text-success size-4" aria-hidden /> {t('common.saved')}
                </>
            )}
        </p>
    );
}
