import { EmptyState } from '@/components/empty-state';
import { MissionCard } from '@/components/missions/mission-card';
import { PageHeader } from '@/components/page-header';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { useDebouncedCallback } from '@/hooks/use-debounced-callback';
import { useFilters } from '@/hooks/use-filters';
import { useTrans } from '@/hooks/use-trans';
import AppLayout from '@/layouts/app-layout';
import { type Difficulty, type Mission, type MissionStatus } from '@/types/engine';
import { Head } from '@inertiajs/react';
import { Search, Target } from 'lucide-react';
import { useState } from 'react';

interface Filters {
    q?: string;
    type?: string;
    difficulty?: string;
    status?: string;
}

interface MissionsIndexProps {
    missions: Mission[];
    filters: Filters;
    types: string[];
    counts: Record<MissionStatus, number>;
}

const ALL = '_all';
const DIFFICULTIES: Difficulty[] = ['easy', 'medium', 'hard'];

export default function MissionsIndex({ missions, filters, types, counts }: MissionsIndexProps) {
    const { t, dir } = useTrans();
    const apply = useFilters(route('missions.index'), filters as Record<string, string | undefined>);
    const [search, setSearch] = useState(filters.q ?? '');
    const searchLater = useDebouncedCallback((value: string) => apply({ q: value || undefined }), 350);
    const total = counts.available + counts.completed + counts.locked;

    return (
        <AppLayout breadcrumbs={[{ title: t('missions.title'), href: route('missions.index') }]}>
            <Head title={t('missions.title')} />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader title={t('missions.title')} description={t('missions.description')} />

                <div className="flex flex-col gap-3 lg:flex-row lg:items-center">
                    <div className="relative flex-1">
                        <Search className="text-muted-foreground pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2" aria-hidden />
                        <Input
                            type="search"
                            value={search}
                            onChange={(event) => {
                                setSearch(event.target.value);
                                searchLater(event.target.value);
                            }}
                            placeholder={t('missions.search')}
                            aria-label={t('missions.search')}
                            className="ps-9"
                        />
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Select dir={dir} value={filters.type ?? ALL} onValueChange={(value) => apply({ type: value === ALL ? undefined : value })}>
                            <SelectTrigger className="w-40" aria-label={t('missions.all_types')}>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={ALL}>{t('missions.all_types')}</SelectItem>
                                {types.map((type) => (
                                    <SelectItem key={type} value={type}>
                                        {t(`missions.types.${type}`)}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Select
                            dir={dir}
                            value={filters.difficulty ?? ALL}
                            onValueChange={(value) => apply({ difficulty: value === ALL ? undefined : value })}
                        >
                            <SelectTrigger className="w-40" aria-label={t('missions.all_difficulties')}>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={ALL}>{t('missions.all_difficulties')}</SelectItem>
                                {DIFFICULTIES.map((level) => (
                                    <SelectItem key={level} value={level}>
                                        {t(`missions.difficulty.${level}`)}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <ToggleGroup
                    type="single"
                    dir={dir}
                    value={filters.status ?? ALL}
                    onValueChange={(value) => value && apply({ status: value === ALL ? undefined : value })}
                    className="w-fit flex-wrap justify-start rounded-lg border p-1"
                    aria-label={t('filters.filters')}
                >
                    <ToggleGroupItem value={ALL} className="px-3 text-sm">
                        {t('common.all')} <span className="text-muted-foreground ms-1 tabular-nums">{total}</span>
                    </ToggleGroupItem>
                    {(['available', 'completed', 'locked'] as const).map((status) => (
                        <ToggleGroupItem key={status} value={status} className="px-3 text-sm">
                            {t(`missions.status.${status}`)} <span className="text-muted-foreground ms-1 tabular-nums">{counts[status]}</span>
                        </ToggleGroupItem>
                    ))}
                </ToggleGroup>

                {missions.length > 0 ? (
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        {missions.map((mission) => (
                            <MissionCard key={mission.id} mission={mission} />
                        ))}
                    </div>
                ) : (
                    <EmptyState icon={Target} title={total > 0 ? t('missions.empty') : t('missions.empty_all')} />
                )}
            </div>
        </AppLayout>
    );
}
