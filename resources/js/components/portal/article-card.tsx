import { Badge } from '@/components/ui/badge';
import { Card } from '@/components/ui/card';
import { useTrans } from '@/hooks/use-trans';
import { formatDate } from '@/lib/format';
import { type ArticleCard as Article } from '@/types/engine';
import { Link } from '@inertiajs/react';
import { Newspaper } from 'lucide-react';

export function ArticleCard({ article }: { article: Article }) {
    const { locale } = useTrans();

    return (
        <Link href={route('portal.show', article.slug)} prefetch className="group focus-visible:outline-none">
            <Card className="group-hover:border-primary/50 group-focus-visible:ring-ring flex h-full flex-col overflow-hidden py-0 transition-colors group-focus-visible:ring-2">
                <div className="from-primary/15 to-secondary/15 relative aspect-video bg-gradient-to-br">
                    {article.cover ? (
                        <img src={article.cover.url} alt={article.cover.alt} loading="lazy" className="size-full object-cover" />
                    ) : (
                        <Newspaper className="text-primary/50 absolute inset-0 m-auto size-10" aria-hidden />
                    )}
                </div>
                <div className="flex flex-1 flex-col gap-2 p-4">
                    <div className="flex items-center justify-between gap-2">
                        {article.category && <Badge variant="secondary">{article.category.name}</Badge>}
                        <time className="text-muted-foreground ms-auto text-xs" dateTime={article.published_at ?? undefined}>
                            {formatDate(article.published_at, locale)}
                        </time>
                    </div>
                    <h2 className="leading-snug font-semibold">{article.title}</h2>
                    {article.excerpt && <p className="text-muted-foreground line-clamp-3 text-sm">{article.excerpt}</p>}
                </div>
            </Card>
        </Link>
    );
}
