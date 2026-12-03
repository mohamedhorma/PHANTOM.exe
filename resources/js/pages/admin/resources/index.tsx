import { ConfirmDialog } from '@/components/confirm-dialog';
import { type Column, DataTable } from '@/components/data-table/data-table';
import { type FilterConfig } from '@/components/data-table/data-table-filters';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useTrans } from '@/hooks/use-trans';
import AppLayout from '@/layouts/app-layout';
import { formatDate, formatNumber } from '@/lib/format';
import { type BreadcrumbItem, type Paginated, type TableQuery } from '@/types';
import { type Option, type ResourceMeta } from '@/types/admin';
import { Head, Link, router } from '@inertiajs/react';
import { ExternalLink, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';

interface Row {
    id: number;
    title?: string;
    subtitle?: string;
    _links: { label: string; url: string }[];
    _url: string | null;
    [key: string]: unknown;
}

interface ResourceIndexProps {
    resource: ResourceMeta;
    columns: { key: string; type: 'title' | 'text' | 'badge' | 'status' | 'number' | 'date'; label: string; sortable: boolean }[];
    filters: { key: string; label: string; field: string | null; options: Option[] }[];
    rows: Paginated<Row>;
    query: TableQuery;
    perPageOptions: number[];
}

const statusVariant = { published: 'default', draft: 'secondary', archived: 'outline' } as const;

/** List page of any admin resource: columns and filters come from its App\Admin\Resources class. */
export default function ResourceIndex({ resource, columns, filters, rows, query, perPageOptions }: ResourceIndexProps) {
    const { t, locale } = useTrans();
    const [deleting, setDeleting] = useState<Row | null>(null);
    const [processing, setProcessing] = useState(false);

    const breadcrumbs: BreadcrumbItem[] = [
        { title: t('nav.content'), href: route('admin.index') },
        { title: resource.title, href: route('admin.resources.index', resource.key) },
    ];

    const editUrl = (row: Row) => route('admin.resources.edit', [resource.key, row.id]);

    // "New" from a filtered list (e.g. one story's scenes) preselects that parent.
    const preset = Object.fromEntries(
        filters.filter((filter) => filter.field && query.filter[filter.key]).map((filter) => [`preset[${filter.field}]`, query.filter[filter.key]]),
    );
    const createUrl = route('admin.resources.create', { resource: resource.key, ...preset });

    const renderCell = (type: ResourceIndexProps['columns'][number]['type'], value: unknown, row: Row) => {
        if (value === null || value === undefined || value === '') return <span className="text-muted-foreground">—</span>;
        switch (type) {
            case 'title':
                return (
                    <Link href={editUrl(row)} className="block min-w-0 hover:underline">
                        <span className="block truncate font-medium">{String(value)}</span>
                        {row.subtitle && <span className="text-muted-foreground block truncate text-xs">{row.subtitle}</span>}
                    </Link>
                );
            case 'status':
                return <Badge variant={statusVariant[value as keyof typeof statusVariant] ?? 'outline'}>{t(`admin.status.${value}`)}</Badge>;
            case 'badge':
                return <Badge variant="outline">{String(value)}</Badge>;
            case 'number':
                return <span className="tabular-nums">{formatNumber(Number(value), locale)}</span>;
            case 'date':
                return <span className="tabular-nums">{formatDate(String(value), locale)}</span>;
            default:
                return String(value);
        }
    };

    const tableColumns: Column<Row>[] = [
        ...columns.map((column) => ({
            key: column.key,
            header: column.label,
            sortable: column.sortable,
            hideable: column.type !== 'title',
            className: column.type === 'title' ? 'max-w-80' : column.type === 'number' ? 'w-24' : undefined,
            cell: (row: Row) => renderCell(column.type, row[column.key], row),
        })),
        {
            key: 'actions',
            header: t('common.actions'),
            hideable: false,
            className: 'text-end',
            cell: (row) => (
                <div className="flex items-center justify-end gap-1 whitespace-nowrap">
                    {row._links.map((link) => (
                        <Button key={link.url} variant="outline" size="sm" className="h-7 px-2 text-xs" asChild>
                            <Link href={link.url}>{link.label}</Link>
                        </Button>
                    ))}
                    {row._url && (
                        <Button variant="ghost" size="icon" className="size-8" asChild>
                            <a href={row._url} target="_blank" rel="noreferrer" aria-label={t('admin.view')} title={t('admin.view')}>
                                <ExternalLink />
                            </a>
                        </Button>
                    )}
                    <Button variant="ghost" size="icon" className="size-8" asChild>
                        <Link href={editUrl(row)} aria-label={t('common.edit')} title={t('common.edit')}>
                            <Pencil />
                        </Link>
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        className="hover:text-destructive size-8"
                        onClick={() => setDeleting(row)}
                        aria-label={t('common.delete')}
                        title={t('common.delete')}
                    >
                        <Trash2 />
                    </Button>
                </div>
            ),
        },
    ];

    const filterConfig: FilterConfig[] = filters.map((filter) => ({
        key: filter.key,
        type: 'select',
        label: filter.label,
        placeholder: t('common.all'),
        options: filter.options,
    }));

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={resource.title} />

            <div className="space-y-6 p-4 md:p-6">
                <PageHeader
                    title={resource.title}
                    description={resource.description}
                    actions={
                        <Button asChild>
                            <Link href={createUrl}>
                                <Plus />
                                {t('admin.newItem', { name: resource.singular })}
                            </Link>
                        </Button>
                    }
                />

                <DataTable columns={tableColumns} paginator={rows} query={query} perPageOptions={perPageOptions} filters={filterConfig} />
            </div>

            <ConfirmDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                onConfirm={() =>
                    deleting &&
                    router.delete(route('admin.resources.destroy', [resource.key, deleting.id]), {
                        preserveScroll: true,
                        onStart: () => setProcessing(true),
                        onFinish: () => {
                            setProcessing(false);
                            setDeleting(null);
                        },
                    })
                }
                title={t('admin.deleteTitle', { name: deleting?.title ?? '' })}
                description={t('admin.deleteConfirm')}
                confirmText={t('common.delete')}
                destructive
                processing={processing}
            />
        </AppLayout>
    );
}
