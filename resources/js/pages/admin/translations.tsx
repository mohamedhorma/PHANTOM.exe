import { PageHeader } from '@/components/page-header';
import { SimplePagination } from '@/components/simple-pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useDebouncedCallback } from '@/hooks/use-debounced-callback';
import { useFilters } from '@/hooks/use-filters';
import { useTrans } from '@/hooks/use-trans';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type Paginated } from '@/types';
import { type LocaleMeta } from '@/types/admin';
import { Head, router } from '@inertiajs/react';
import { LoaderCircle, Search } from 'lucide-react';
import { useState } from 'react';

interface TranslationRow {
    key: string;
    values: Record<string, { default: string | null; override: string | null }>;
}

interface TranslationsProps {
    /** Named `rows`: a `translations` prop would replace the shared interface strings. */
    rows: Paginated<TranslationRow>;
    groups: string[];
    query: { search: string; group: string | null; missing: boolean };
    locales: LocaleMeta[];
    overrides: number;
}

const ALL = '__all__';

/** Interface strings in every language; edits are stored over the lang files. */
export default function Translations({ rows, groups, query, locales, overrides }: TranslationsProps) {
    const { t } = useTrans();
    const [search, setSearch] = useState(query.search);
    const breadcrumbs: BreadcrumbItem[] = [{ title: t('nav.translations'), href: route('admin.translations.index') }];

    const apply = useFilters(route('admin.translations.index'), {
        search: query.search || undefined,
        group: query.group ?? undefined,
        missing: query.missing ? '1' : undefined,
    });
    const applySearch = useDebouncedCallback((value: string) => apply({ search: value || undefined }), 300);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={t('nav.translations')} />

            <div className="space-y-6 p-4 md:p-6">
                <PageHeader title={t('nav.translations')} description={t('admin.translations.description', { count: overrides })} />

                <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div className="relative w-full sm:max-w-xs">
                        <Search className="text-muted-foreground pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2" />
                        <Input
                            type="search"
                            value={search}
                            onChange={(e) => {
                                setSearch(e.target.value);
                                applySearch(e.target.value);
                            }}
                            placeholder={t('admin.translations.search')}
                            aria-label={t('common.search')}
                            className="ps-9"
                        />
                    </div>
                    <Select value={query.group ?? ALL} onValueChange={(group) => apply({ group: group === ALL ? undefined : group })}>
                        <SelectTrigger className="w-full sm:w-48" aria-label={t('admin.translations.group')}>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={ALL}>{t('admin.translations.allGroups')}</SelectItem>
                            {groups.map((group) => (
                                <SelectItem key={group} value={group}>
                                    {group}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <div className="flex items-center gap-2">
                        <Checkbox
                            id="missing"
                            checked={query.missing}
                            onCheckedChange={(checked) => apply({ missing: checked === true ? '1' : undefined })}
                        />
                        <Label htmlFor="missing" className="font-normal">
                            {t('admin.translations.missingOnly')}
                        </Label>
                    </div>
                </div>

                <div className="space-y-3">
                    {rows.data.length === 0 && <p className="text-muted-foreground py-8 text-center text-sm">{t('table.noResults')}</p>}
                    {rows.data.map((row) => (
                        <TranslationEditor key={row.key} row={row} locales={locales} />
                    ))}
                </div>

                <SimplePagination
                    currentPage={rows.current_page}
                    lastPage={rows.last_page}
                    prevUrl={rows.prev_page_url ?? null}
                    nextUrl={rows.next_page_url ?? null}
                />
            </div>
        </AppLayout>
    );
}

function TranslationEditor({ row, locales }: { row: TranslationRow; locales: LocaleMeta[] }) {
    const { t } = useTrans();
    const initial = Object.fromEntries(
        locales.map((locale) => [locale.code, row.values[locale.code]?.override ?? row.values[locale.code]?.default ?? '']),
    );
    const [values, setValues] = useState<Record<string, string>>(initial);
    const [saving, setSaving] = useState(false);
    const changed = locales.some((locale) => values[locale.code] !== initial[locale.code]);
    const overridden = locales.some((locale) => row.values[locale.code]?.override !== null && row.values[locale.code]?.override !== undefined);

    const save = (next: Record<string, string>) =>
        router.put(
            route('admin.translations.update'),
            { key: row.key, values: next },
            { preserveScroll: true, preserveState: true, onStart: () => setSaving(true), onFinish: () => setSaving(false) },
        );

    return (
        <Card className="gap-3 p-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <code className="text-sm font-medium break-all">{row.key}</code>
                <div className="flex items-center gap-2">
                    {overridden && <Badge variant="secondary">{t('admin.translations.edited')}</Badge>}
                    {overridden && (
                        <Button
                            variant="ghost"
                            size="sm"
                            disabled={saving}
                            onClick={() => {
                                const defaults = Object.fromEntries(locales.map((locale) => [locale.code, row.values[locale.code]?.default ?? '']));
                                setValues(defaults);
                                save(Object.fromEntries(locales.map((locale) => [locale.code, ''])));
                            }}
                        >
                            {t('admin.translations.restore')}
                        </Button>
                    )}
                    <Button size="sm" disabled={!changed || saving} onClick={() => save(values)}>
                        {saving && <LoaderCircle className="animate-spin" />}
                        {t('common.save')}
                    </Button>
                </div>
            </div>
            <div className="grid gap-3 md:grid-cols-3">
                {locales.map((locale) => {
                    const id = `${row.key}-${locale.code}`;
                    const fallback = row.values[locale.code]?.default ?? '';
                    const value = values[locale.code] ?? '';

                    return (
                        <div key={locale.code} className="grid gap-1">
                            <Label htmlFor={id} className="text-muted-foreground text-xs uppercase">
                                {locale.name}
                            </Label>
                            <Textarea
                                id={id}
                                dir={locale.dir}
                                lang={locale.code}
                                rows={value.length > 60 ? 3 : 1}
                                className="min-h-9"
                                value={value}
                                placeholder={fallback}
                                aria-invalid={value.trim() === '' && fallback === ''}
                                onChange={(e) => setValues({ ...values, [locale.code]: e.target.value })}
                            />
                        </div>
                    );
                })}
            </div>
        </Card>
    );
}
