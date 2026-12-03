import { DataTableFilters, type FilterConfig } from '@/components/data-table/data-table-filters';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useTableQuery } from '@/hooks/use-table-query';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import { type Paginated, type TableQuery } from '@/types';
import { ArrowDown, ArrowUp, ArrowUpDown, ChevronLeft, ChevronRight, ChevronsLeft, ChevronsRight, Search, SlidersHorizontal, X } from 'lucide-react';
import { type ReactNode, useEffect, useRef, useState } from 'react';

export interface Column<T> {
    key: string;
    header: string;
    /** Must be a column the controller accepts in `sort`. */
    sortable?: boolean;
    /** Allow hiding from the column menu (default true). */
    hideable?: boolean;
    className?: string;
    cell?: (row: T) => ReactNode;
}

interface DataTableProps<T> {
    columns: Column<T>[];
    paginator: Paginated<T>;
    query: TableQuery;
    perPageOptions?: number[];
    filters?: FilterConfig[];
    searchPlaceholder?: string;
    rowKey?: (row: T) => string | number;
}

/**
 * Server-driven table: search, sorting, filters and paging are URL query
 * parameters handled by the controller (Laravel paginator), so it scales to
 * any number of rows and the view can be shared or reloaded.
 */
export function DataTable<T extends { id: string | number }>({
    columns,
    paginator,
    query,
    perPageOptions = [10, 25, 50],
    filters = [],
    searchPlaceholder,
    rowKey = (row) => row.id,
}: DataTableProps<T>) {
    const { t } = useTrans();
    const { apply, reset, processing, activeFilters } = useTableQuery(query);
    const [hidden, setHidden] = useState<string[]>([]);
    const [search, setSearch] = useState(query.search);

    const lastSent = useRef(query.search);

    // Keep the box in sync when the query changes elsewhere (e.g. "clear filters"),
    // but never overwrite what the user typed while their own search was in flight.
    useEffect(() => {
        if (query.search !== lastSent.current) {
            lastSent.current = query.search;
            setSearch(query.search);
        }
    }, [query.search]);

    // Debounce typing so each keystroke is not a request.
    useEffect(() => {
        if (search === lastSent.current) return;
        const timer = setTimeout(() => {
            lastSent.current = search;
            apply({ search });
        }, 300);
        return () => clearTimeout(timer);
    }, [search, apply]);

    const visibleColumns = columns.filter((column) => !hidden.includes(column.key));

    // Sort cycle carried over from the original table: asc → desc → none.
    const toggleSort = (key: string) => {
        if (query.sort !== key) return apply({ sort: key, direction: 'asc' });
        if (query.direction === 'asc') return apply({ sort: key, direction: 'desc' });
        return apply({ sort: null, direction: null });
    };

    const SortIcon = ({ column }: { column: Column<T> }) => {
        if (query.sort !== column.key) return <ArrowUpDown className="size-3.5 opacity-40" />;
        return query.direction === 'asc' ? <ArrowUp className="size-3.5" /> : <ArrowDown className="size-3.5" />;
    };

    const { current_page: page, last_page: lastPage } = paginator;
    const goTo = (target: number) => apply({ page: Math.min(Math.max(target, 1), lastPage) });

    return (
        <div className="space-y-4">
            {/* Toolbar: search + column visibility, then filters */}
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div className="relative w-full sm:max-w-xs">
                    <Search className="text-muted-foreground pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2" />
                    <Input
                        type="search"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder={searchPlaceholder ?? t('filters.searchPlaceholder')}
                        aria-label={t('common.search')}
                        className="h-9 ps-9 pe-9"
                    />
                    {search && (
                        <button
                            type="button"
                            onClick={() => setSearch('')}
                            className="text-muted-foreground hover:text-foreground absolute end-3 top-1/2 -translate-y-1/2"
                            aria-label={t('common.close')}
                        >
                            <X className="size-4" />
                        </button>
                    )}
                </div>

                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button variant="outline" size="sm" className="h-9 self-end sm:self-auto">
                            <SlidersHorizontal />
                            {t('table.columns')}
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" className="w-52">
                        <DropdownMenuLabel>{t('table.toggleColumns')}</DropdownMenuLabel>
                        <DropdownMenuSeparator />
                        {columns
                            .filter((column) => column.hideable !== false)
                            .map((column) => (
                                <DropdownMenuCheckboxItem
                                    key={column.key}
                                    checked={!hidden.includes(column.key)}
                                    onCheckedChange={(checked) =>
                                        setHidden((prev) => (checked ? prev.filter((key) => key !== column.key) : [...prev, column.key]))
                                    }
                                    onSelect={(e) => e.preventDefault()}
                                >
                                    {column.header}
                                </DropdownMenuCheckboxItem>
                            ))}
                        {hidden.length > 0 && (
                            <>
                                <DropdownMenuSeparator />
                                <Button variant="ghost" size="sm" className="w-full" onClick={() => setHidden([])}>
                                    {t('table.showAll')}
                                </Button>
                            </>
                        )}
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>

            {filters.length > 0 && (
                <DataTableFilters filters={filters} values={query.filter} onChange={apply} onReset={reset} activeCount={activeFilters} />
            )}

            {/* Table */}
            <div className={cn('rounded-lg border transition-opacity', processing && 'opacity-60')} aria-busy={processing}>
                <Table>
                    <TableHeader>
                        <TableRow className="hover:bg-transparent">
                            {visibleColumns.map((column) => (
                                <TableHead
                                    key={column.key}
                                    className={column.className}
                                    aria-sort={query.sort === column.key ? (query.direction === 'asc' ? 'ascending' : 'descending') : undefined}
                                >
                                    {column.sortable ? (
                                        <button
                                            type="button"
                                            onClick={() => toggleSort(column.key)}
                                            className="hover:text-foreground inline-flex items-center gap-1.5"
                                        >
                                            {column.header}
                                            <SortIcon column={column} />
                                        </button>
                                    ) : (
                                        column.header
                                    )}
                                </TableHead>
                            ))}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {paginator.data.length > 0 ? (
                            paginator.data.map((row) => (
                                <TableRow key={rowKey(row)}>
                                    {visibleColumns.map((column) => (
                                        <TableCell key={column.key} className={column.className}>
                                            {column.cell ? column.cell(row) : String((row as Record<string, unknown>)[column.key] ?? '')}
                                        </TableCell>
                                    ))}
                                </TableRow>
                            ))
                        ) : (
                            <TableRow className="hover:bg-transparent">
                                <TableCell colSpan={visibleColumns.length} className="text-muted-foreground h-24 text-center">
                                    {activeFilters > 0 ? t('table.noResults') : t('table.noData')}
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
            </div>

            {/* Footer: rows per page, range, page navigation */}
            <div className="flex flex-col-reverse items-center justify-between gap-3 sm:flex-row">
                <div className="text-muted-foreground flex items-center gap-2 text-sm">
                    <span>{t('table.rowsPerPage')}</span>
                    <Select value={String(query.per_page)} onValueChange={(value) => apply({ per_page: Number(value) })}>
                        <SelectTrigger className="h-8 w-18" aria-label={t('table.rowsPerPage')}>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {perPageOptions.map((size) => (
                                <SelectItem key={size} value={String(size)}>
                                    {size}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>

                {paginator.total > 0 && (
                    <div className="flex items-center gap-3">
                        <span className="text-muted-foreground text-sm">
                            {t('table.showing', { from: paginator.from ?? 0, to: paginator.to ?? 0, total: paginator.total })}
                        </span>
                        <nav className="flex items-center gap-1" aria-label={t('pagination.label')}>
                            {(
                                [
                                    [ChevronsLeft, 1, 'table.first'],
                                    [ChevronLeft, page - 1, 'table.previous'],
                                    [ChevronRight, page + 1, 'table.next'],
                                    [ChevronsRight, lastPage, 'table.last'],
                                ] as const
                            ).map(([Icon, target, label], index) => (
                                <Button
                                    key={label}
                                    variant="outline"
                                    size="icon"
                                    className={cn('size-8', index === 2 && 'ms-1')}
                                    disabled={index < 2 ? page <= 1 : page >= lastPage}
                                    onClick={() => goTo(target)}
                                    aria-label={t(label)}
                                    title={t(label)}
                                >
                                    <Icon className="rtl:-scale-x-100" />
                                </Button>
                            ))}
                        </nav>
                    </div>
                )}
            </div>
        </div>
    );
}
