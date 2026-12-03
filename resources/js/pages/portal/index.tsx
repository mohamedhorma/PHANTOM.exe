import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { ArticleCard } from '@/components/portal/article-card';
import { SimplePagination } from '@/components/simple-pagination';
import { Input } from '@/components/ui/input';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { useDebouncedCallback } from '@/hooks/use-debounced-callback';
import { useFilters } from '@/hooks/use-filters';
import { useTrans } from '@/hooks/use-trans';
import AppLayout from '@/layouts/app-layout';
import { type Paginated } from '@/types';
import { type ArticleCard as Article } from '@/types/engine';
import { Head } from '@inertiajs/react';
import { Newspaper, Search } from 'lucide-react';
import { useState } from 'react';

interface PortalIndexProps {
    articles: Paginated<Article>;
    categories: { slug: string; name: string | null; count: number }[];
    filters: { q?: string; category?: string };
    total: number;
}

const ALL = '_all';

export default function PortalIndex({ articles, categories, filters, total }: PortalIndexProps) {
    const { t, dir } = useTrans();
    const apply = useFilters(route('portal.index'), filters);
    const [search, setSearch] = useState(filters.q ?? '');
    const searchLater = useDebouncedCallback((value: string) => apply({ q: value || undefined }), 350);

    return (
        <AppLayout breadcrumbs={[{ title: t('portal.title'), href: route('portal.index') }]}>
            <Head title={t('portal.title')} />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader title={t('portal.title')} description={`${t('portal.description')} · ${t('portal.count', { count: total })}`} />

                <div className="relative">
                    <Search className="text-muted-foreground pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2" aria-hidden />
                    <Input
                        type="search"
                        value={search}
                        onChange={(event) => {
                            setSearch(event.target.value);
                            searchLater(event.target.value);
                        }}
                        placeholder={t('portal.search')}
                        aria-label={t('portal.search')}
                        className="ps-9"
                    />
                </div>

                {categories.length > 0 && (
                    <ToggleGroup
                        type="single"
                        dir={dir}
                        value={filters.category ?? ALL}
                        onValueChange={(value) => value && apply({ category: value === ALL ? undefined : value })}
                        className="w-fit flex-wrap justify-start gap-1"
                        aria-label={t('filters.filters')}
                    >
                        <ToggleGroupItem value={ALL} className="rounded-full border px-3 text-sm">
                            {t('portal.all_categories')}
                        </ToggleGroupItem>
                        {categories.map((category) => (
                            <ToggleGroupItem key={category.slug} value={category.slug} className="rounded-full border px-3 text-sm">
                                {category.name} <span className="text-muted-foreground ms-1 tabular-nums">{category.count}</span>
                            </ToggleGroupItem>
                        ))}
                    </ToggleGroup>
                )}

                {articles.data.length > 0 ? (
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        {articles.data.map((article) => (
                            <ArticleCard key={article.slug} article={article} />
                        ))}
                    </div>
                ) : (
                    <EmptyState icon={Newspaper} title={t('portal.empty')} />
                )}

                <SimplePagination
                    currentPage={articles.current_page}
                    lastPage={articles.last_page}
                    prevUrl={articles.prev_page_url ?? null}
                    nextUrl={articles.next_page_url ?? null}
                />
            </div>
        </AppLayout>
    );
}
