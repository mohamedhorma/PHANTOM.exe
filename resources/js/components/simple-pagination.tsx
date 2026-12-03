import { Button } from '@/components/ui/button';
import { useTrans } from '@/hooks/use-trans';
import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';

interface SimplePaginationProps {
    currentPage: number;
    lastPage: number;
    prevUrl: string | null;
    nextUrl: string | null;
}

/** Previous / next links for paginated lists (URLs keep the active filters). */
export function SimplePagination({ currentPage, lastPage, prevUrl, nextUrl }: SimplePaginationProps) {
    const { t } = useTrans();

    if (lastPage <= 1) return null;

    return (
        <nav className="flex items-center justify-between gap-2" aria-label={t('pagination.page', { current: currentPage, last: lastPage })}>
            <Button variant="outline" size="sm" asChild={!!prevUrl} disabled={!prevUrl}>
                {prevUrl ? (
                    <Link href={prevUrl} preserveScroll={false}>
                        <ChevronLeft className="rtl:-scale-x-100" /> {t('pagination.previous')}
                    </Link>
                ) : (
                    <span>
                        <ChevronLeft className="rtl:-scale-x-100" /> {t('pagination.previous')}
                    </span>
                )}
            </Button>
            <span className="text-muted-foreground text-sm">{t('pagination.page', { current: currentPage, last: lastPage })}</span>
            <Button variant="outline" size="sm" asChild={!!nextUrl} disabled={!nextUrl}>
                {nextUrl ? (
                    <Link href={nextUrl}>
                        {t('pagination.next')} <ChevronRight className="rtl:-scale-x-100" />
                    </Link>
                ) : (
                    <span>
                        {t('pagination.next')} <ChevronRight className="rtl:-scale-x-100" />
                    </span>
                )}
            </Button>
        </nav>
    );
}
