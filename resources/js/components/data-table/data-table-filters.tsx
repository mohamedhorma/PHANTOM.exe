import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { type TableQueryChanges } from '@/hooks/use-table-query';
import { useTrans } from '@/hooks/use-trans';
import { X } from 'lucide-react';

export interface FilterOption {
    value: string;
    label: string;
}

export type FilterConfig =
    | { key: string; type: 'select'; label: string; placeholder: string; options: FilterOption[] }
    | { key: string; type: 'checkbox'; label: string }
    | { key: string; type: 'date' | 'number'; label: string; min?: number | string; max?: number | string };

/** Radix Select cannot hold an empty value, so "no filter" uses this sentinel. */
const ALL = '__all__';

interface DataTableFiltersProps {
    filters: FilterConfig[];
    values: Record<string, string>;
    onChange: (changes: TableQueryChanges) => void;
    onReset: () => void;
    activeCount: number;
}

export function DataTableFilters({ filters, values, onChange, onReset, activeCount }: DataTableFiltersProps) {
    const { t } = useTrans();
    const set = (key: string, value: string | null) => onChange({ filter: { [key]: value } });

    return (
        <div className="flex flex-wrap items-end gap-3">
            {filters.map((filter) => {
                const id = `filter-${filter.key}`;
                const value = values[filter.key] ?? '';

                switch (filter.type) {
                    case 'select':
                        return (
                            <div key={filter.key} className="grid gap-1.5">
                                <Label htmlFor={id} className="text-muted-foreground text-xs">
                                    {filter.label}
                                </Label>
                                <Select value={value || ALL} onValueChange={(v) => set(filter.key, v === ALL ? null : v)}>
                                    <SelectTrigger id={id} className="h-9 w-full sm:w-44">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value={ALL}>{filter.placeholder}</SelectItem>
                                        {filter.options.map((option) => (
                                            <SelectItem key={option.value} value={option.value}>
                                                {option.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        );

                    case 'checkbox':
                        return (
                            <div key={filter.key} className="flex h-9 items-center gap-2">
                                <Checkbox
                                    id={id}
                                    checked={value === '1'}
                                    onCheckedChange={(checked) => set(filter.key, checked === true ? '1' : null)}
                                />
                                <Label htmlFor={id} className="font-normal">
                                    {filter.label}
                                </Label>
                            </div>
                        );

                    default:
                        return (
                            <div key={filter.key} className="grid gap-1.5">
                                <Label htmlFor={id} className="text-muted-foreground text-xs">
                                    {filter.label}
                                </Label>
                                <Input
                                    // Remount when the applied value changes (e.g. "clear filters").
                                    key={value}
                                    id={id}
                                    type={filter.type}
                                    defaultValue={value}
                                    min={filter.min}
                                    max={filter.max}
                                    className="h-9 w-full sm:w-40"
                                    onBlur={(e) => e.target.value !== value && set(filter.key, e.target.value || null)}
                                    onKeyDown={(e) => e.key === 'Enter' && set(filter.key, e.currentTarget.value || null)}
                                />
                            </div>
                        );
                }
            })}

            {activeCount > 0 && (
                <Button variant="ghost" size="sm" className="h-9" onClick={onReset}>
                    <X />
                    {t('filters.clearFilters')}
                </Button>
            )}
        </div>
    );
}
