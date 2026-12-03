import { ContentBlocks } from '@/components/content/content-blocks';
import { SaveOfflineButton } from '@/components/offline/save-offline-button';
import { ArticleCard } from '@/components/portal/article-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useTrans } from '@/hooks/use-trans';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { type ArticleCard as Card, type ContentBlock } from '@/types/engine';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';

interface ArticleProps {
    article: Card & { blocks: ContentBlock[] };
    related: Card[];
}

export default function Article({ article, related }: ArticleProps) {
    const { t, locale } = useTrans();

    return (
        <AppLayout
            breadcrumbs={[
                { title: t('portal.title'), href: route('portal.index') },
                { title: article.title ?? '', href: route('portal.show', article.slug) },
            ]}
        >
            <Head title={article.title ?? t('portal.title')} />

            <div className="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <Button variant="ghost" size="sm" className="-ms-2 w-fit" asChild>
                        <Link href={route('portal.index')}>
                            <ArrowLeft className="rtl:-scale-x-100" /> {t('portal.back')}
                        </Link>
                    </Button>
                    <SaveOfflineButton title={article.title ?? ''} kind="article" content={article} />
                </div>

                <article className="space-y-6">
                    <header className="space-y-3">
                        <div className="flex flex-wrap items-center gap-2 text-sm">
                            {article.category && (
                                <Link href={route('portal.index', { category: article.category.slug })}>
                                    <Badge variant="secondary">{article.category.name}</Badge>
                                </Link>
                            )}
                            <time className="text-muted-foreground" dateTime={article.published_at ?? undefined}>
                                {formatDate(article.published_at, locale, { dateStyle: 'long' })}
                            </time>
                        </div>
                        <h1 className="text-3xl font-semibold tracking-tight">{article.title}</h1>
                        {article.excerpt && <p className="text-muted-foreground text-lg">{article.excerpt}</p>}
                    </header>

                    {article.cover && (
                        <img src={article.cover.url} alt={article.cover.alt} className="aspect-video w-full rounded-xl border object-cover" />
                    )}

                    <ContentBlocks blocks={article.blocks} />
                </article>

                {related.length > 0 && (
                    <section className="space-y-4">
                        <Separator />
                        <h2 className="font-semibold">{t('portal.related')}</h2>
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {related.map((item) => (
                                <ArticleCard key={item.slug} article={item} />
                            ))}
                        </div>
                    </section>
                )}
            </div>
        </AppLayout>
    );
}
