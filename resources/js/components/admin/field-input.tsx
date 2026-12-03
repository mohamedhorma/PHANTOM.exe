import { MediaPicker } from '@/components/admin/media-picker';
import { TranslatableInput } from '@/components/admin/translatable-input';
import InputError from '@/components/input-error';
import { iconNames, namedIcon } from '@/components/named-icon';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import { type FieldSchema, type FieldValues } from '@/types/admin';
import { ArrowDown, ArrowUp, Plus, Trash2 } from 'lucide-react';
import { useRef, useState } from 'react';

/** Radix Select cannot hold an empty value, so "none" uses this sentinel. */
const NONE = '__none__';

type Errors = Record<string, string>;

/** The value a new repeater row or an untouched field starts with. */
export function emptyValue(field: FieldSchema): unknown {
    if (field.translatable) return {};
    switch (field.type) {
        case 'checkbox':
            return false;
        case 'repeater':
        case 'multiselect':
        case 'list':
            return [];
        case 'group':
        case 'variant':
            return {};
        case 'media':
        case 'json':
            return null;
        default:
            return '';
    }
}

const isWide = (field: FieldSchema) => !field.half || ['repeater', 'group', 'variant', 'json', 'html'].includes(field.type);

interface FieldGroupProps {
    fields: FieldSchema[];
    values: FieldValues;
    onChange: (values: FieldValues) => void;
    errors: Errors;
    /** Dot path of this group inside the form ('' at the top level). */
    path?: string;
}

/** A set of fields laid out on a two-column grid; nested groups use the same component. */
export function FieldGroup({ fields, values, onChange, errors, path = '' }: FieldGroupProps) {
    return (
        <div className="grid gap-x-4 gap-y-5 sm:grid-cols-2">
            {fields.map((field) => {
                const fieldPath = path ? `${path}.${field.name}` : field.name;

                return (
                    <div key={field.name} className={cn('min-w-0', isWide(field) && 'sm:col-span-2')}>
                        <FieldInput
                            field={field}
                            path={fieldPath}
                            value={values[field.name] ?? emptyValue(field)}
                            siblings={values}
                            onChange={(value) => onChange({ ...values, [field.name]: value })}
                            errors={errors}
                        />
                    </div>
                );
            })}
        </div>
    );
}

interface FieldInputProps {
    field: FieldSchema;
    path: string;
    value: unknown;
    siblings: FieldValues;
    onChange: (value: unknown) => void;
    errors: Errors;
}

function FieldInput({ field, path, value, siblings, onChange, errors }: FieldInputProps) {
    const id = `field-${path.replaceAll('.', '-')}`;
    const error = errors[path];
    const errorLocales = field.translatable
        ? Object.keys(errors)
              .filter((key) => key.startsWith(`${path}.`))
              .map((key) => key.slice(path.length + 1))
        : [];
    const localeError = errorLocales.length > 0 ? errors[`${path}.${errorLocales[0]}`] : undefined;

    if (field.type === 'checkbox') {
        return (
            <div className="space-y-1">
                <div className="flex items-center gap-2 pt-1">
                    <Checkbox id={id} checked={value === true} onCheckedChange={(checked) => onChange(checked === true)} />
                    <Label htmlFor={id} className="font-normal">
                        {field.label}
                    </Label>
                </div>
                {field.hint && <p className="text-muted-foreground text-xs">{field.hint}</p>}
                <InputError message={error} />
            </div>
        );
    }

    const nested = ['repeater', 'group', 'variant'].includes(field.type);

    return (
        <div className="grid gap-2">
            <Label htmlFor={nested ? undefined : id} className={cn(nested && 'text-base')}>
                {field.label}
                {field.required && <span className="text-destructive"> *</span>}
            </Label>
            {field.translatable ? (
                <TranslatableInput
                    id={id}
                    value={value as Record<string, string>}
                    onChange={onChange}
                    multiline={field.type === 'textarea' || field.type === 'html'}
                    mono={field.type === 'html'}
                    invalid={Boolean(error)}
                    errorLocales={errorLocales}
                />
            ) : (
                <Control field={field} id={id} path={path} value={value} siblings={siblings} onChange={onChange} errors={errors} />
            )}
            {field.hint && <p className="text-muted-foreground text-xs">{field.hint}</p>}
            <InputError message={error ?? localeError} />
        </div>
    );
}

function Control({ field, id, path, value, siblings, onChange, errors }: FieldInputProps & { id: string }) {
    const { t } = useTrans();
    const invalid = Boolean(errors[path]);
    const text = typeof value === 'string' || typeof value === 'number' ? String(value) : '';

    switch (field.type) {
        case 'textarea':
            return <Textarea id={id} value={text} rows={3} aria-invalid={invalid} onChange={(e) => onChange(e.target.value)} />;
        case 'html':
            return (
                <Textarea
                    id={id}
                    value={text}
                    rows={8}
                    className="font-mono text-xs"
                    aria-invalid={invalid}
                    onChange={(e) => onChange(e.target.value)}
                />
            );
        case 'number':
            return (
                <Input
                    id={id}
                    type="number"
                    inputMode="decimal"
                    value={text}
                    min={field.min}
                    max={field.max}
                    step={field.step ?? 1}
                    aria-invalid={invalid}
                    onChange={(e) => onChange(e.target.value)}
                />
            );
        case 'datetime':
            return <Input id={id} type="datetime-local" value={text} aria-invalid={invalid} onChange={(e) => onChange(e.target.value)} />;
        case 'color':
            return (
                <div className="flex gap-2">
                    <input
                        type="color"
                        value={text || '#000000'}
                        onChange={(e) => onChange(e.target.value)}
                        className="h-9 w-12 cursor-pointer rounded-md border p-1"
                        aria-label={field.label}
                    />
                    <Input id={id} value={text} placeholder="#3b82f6" aria-invalid={invalid} onChange={(e) => onChange(e.target.value)} />
                </div>
            );
        case 'media':
            return (
                <MediaPicker
                    id={id}
                    value={typeof value === 'number' ? value : null}
                    onChange={onChange}
                    types={field.mediaTypes}
                    invalid={invalid}
                />
            );
        case 'select':
            return (
                <Select value={text || NONE} onValueChange={(v) => onChange(v === NONE ? '' : v)}>
                    <SelectTrigger id={id} aria-invalid={invalid}>
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {!field.required && <SelectItem value={NONE}>{t('admin.none')}</SelectItem>}
                        {field.required && !text && (
                            <SelectItem value={NONE} disabled>
                                {t('admin.choose')}
                            </SelectItem>
                        )}
                        {field.options?.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            );
        case 'icon':
            return (
                <Select value={text || NONE} onValueChange={(v) => onChange(v === NONE ? '' : v)}>
                    <SelectTrigger id={id} aria-invalid={invalid}>
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={NONE}>{t('admin.none')}</SelectItem>
                        {[...new Set([...iconNames, ...(text ? [text] : [])])].map((name) => {
                            const Icon = namedIcon(name);
                            return (
                                <SelectItem key={name} value={name}>
                                    <Icon className="size-4" aria-hidden /> {name}
                                </SelectItem>
                            );
                        })}
                    </SelectContent>
                </Select>
            );
        case 'multiselect':
            return <MultiSelect id={id} field={field} value={Array.isArray(value) ? (value as string[]) : []} onChange={onChange} />;
        case 'list':
            return (
                <Textarea
                    id={id}
                    rows={3}
                    value={Array.isArray(value) ? value.join('\n') : ''}
                    placeholder={t('admin.onePerLine')}
                    aria-invalid={invalid}
                    onChange={(e) => onChange(e.target.value.split('\n'))}
                />
            );
        case 'json':
            return <JsonInput id={id} value={value} onChange={onChange} invalid={invalid} />;
        case 'repeater':
            return (
                <Repeater field={field} path={path} rows={Array.isArray(value) ? (value as FieldValues[]) : []} onChange={onChange} errors={errors} />
            );
        case 'group':
            return (
                <div className="rounded-lg border p-4">
                    <FieldGroup fields={field.fields ?? []} values={(value as FieldValues) ?? {}} onChange={onChange} errors={errors} path={path} />
                </div>
            );
        case 'variant': {
            const key = String(siblings[field.on ?? ''] ?? '');
            const fields = field.variants?.[key];
            if (!key) return <p className="text-muted-foreground text-sm">—</p>;

            return (
                // Keyed by variant: switching the mission type starts a fresh editor.
                <div key={key} className="rounded-lg border p-4">
                    {fields ? (
                        <FieldGroup fields={fields} values={(value as FieldValues) ?? {}} onChange={onChange} errors={errors} path={path} />
                    ) : (
                        <div className="grid gap-2">
                            <JsonInput id={id} value={value} onChange={onChange} invalid={invalid} />
                            <p className="text-muted-foreground text-xs">{t('admin.jsonHelp')}</p>
                        </div>
                    )}
                </div>
            );
        }
        default:
            return <Input id={id} value={text} aria-invalid={invalid} onChange={(e) => onChange(e.target.value)} />;
    }
}

function MultiSelect({ id, field, value, onChange }: { id: string; field: FieldSchema; value: string[]; onChange: (value: string[]) => void }) {
    const { t } = useTrans();
    const [filter, setFilter] = useState('');
    const options = (field.options ?? []).filter((option) => option.label.toLowerCase().includes(filter.toLowerCase()));
    const toggle = (optionValue: string, checked: boolean) =>
        onChange(checked ? [...value, optionValue] : value.filter((selected) => selected !== optionValue));

    return (
        <div className="rounded-md border">
            {(field.options?.length ?? 0) > 8 && (
                <div className="border-b p-2">
                    <Input value={filter} onChange={(e) => setFilter(e.target.value)} placeholder={t('common.search')} className="h-8" />
                </div>
            )}
            <div id={id} className="max-h-56 space-y-1 overflow-y-auto p-2">
                {options.length === 0 && <p className="text-muted-foreground px-1 text-sm">{t('admin.noOptions')}</p>}
                {options.map((option) => {
                    const optionId = `${id}-${option.value}`;
                    return (
                        <div key={option.value} className="flex items-center gap-2 px-1">
                            <Checkbox
                                id={optionId}
                                checked={value.includes(option.value)}
                                onCheckedChange={(checked) => toggle(option.value, checked === true)}
                            />
                            <Label htmlFor={optionId} className="font-normal">
                                {option.label}
                            </Label>
                        </div>
                    );
                })}
            </div>
        </div>
    );
}

/** JSON edited as text; the value only changes while the text parses. */
function JsonInput({ id, value, onChange, invalid }: { id: string; value: unknown; onChange: (value: unknown) => void; invalid: boolean }) {
    const { t } = useTrans();
    const [text, setText] = useState(() => (value === null || value === undefined ? '' : JSON.stringify(value, null, 2)));
    const [broken, setBroken] = useState(false);

    return (
        <div className="grid gap-1">
            <Textarea
                id={id}
                rows={6}
                value={text}
                spellCheck={false}
                dir="ltr"
                className="font-mono text-xs"
                aria-invalid={invalid || broken}
                onChange={(e) => {
                    setText(e.target.value);
                    if (e.target.value.trim() === '') {
                        setBroken(false);
                        onChange(null);
                        return;
                    }
                    try {
                        onChange(JSON.parse(e.target.value));
                        setBroken(false);
                    } catch {
                        setBroken(true);
                    }
                }}
            />
            {broken && <p className="text-destructive text-xs">{t('admin.invalidJson')}</p>}
        </div>
    );
}

/** Give new rows a fresh key and drop the keys of removed rows. */
function syncKeys(keys: number[], next: number, length: number) {
    for (let key = next; keys.length < length; key++) keys.push(key);
    keys.length = length;
}

function Repeater({
    field,
    path,
    rows,
    onChange,
    errors,
}: {
    field: FieldSchema;
    path: string;
    rows: FieldValues[];
    onChange: (rows: FieldValues[]) => void;
    errors: Errors;
}) {
    const { t } = useTrans();
    const fields = field.fields ?? [];
    const blank = () => Object.fromEntries(fields.map((sub) => [sub.name, emptyValue(sub)]));

    // Stable row identities, so editors with local state (language tab, JSON text)
    // follow their row when rows are moved or removed.
    const keys = useRef<number[]>([]);
    const counter = useRef(0);
    syncKeys(keys.current, counter.current, rows.length);
    counter.current = Math.max(counter.current, ...keys.current, -1) + 1;

    const move = (index: number, offset: number) => {
        const next = [...rows];
        [next[index], next[index + offset]] = [next[index + offset], next[index]];
        [keys.current[index], keys.current[index + offset]] = [keys.current[index + offset], keys.current[index]];
        onChange(next);
    };
    const remove = (index: number) => {
        keys.current.splice(index, 1);
        onChange(rows.filter((_, i) => i !== index));
    };

    return (
        <div className="space-y-3">
            {rows.map((row, index) => (
                <div key={keys.current[index]} className="bg-muted/30 rounded-lg border p-4">
                    <div className="mb-3 flex items-center justify-between gap-2">
                        <span className="text-muted-foreground text-xs font-medium">#{index + 1}</span>
                        <div className="flex gap-1">
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                className="size-7"
                                disabled={index === 0}
                                onClick={() => move(index, -1)}
                                aria-label={t('admin.moveUp')}
                            >
                                <ArrowUp />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                className="size-7"
                                disabled={index === rows.length - 1}
                                onClick={() => move(index, 1)}
                                aria-label={t('admin.moveDown')}
                            >
                                <ArrowDown />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                className="hover:text-destructive size-7"
                                onClick={() => remove(index)}
                                aria-label={t('common.delete')}
                            >
                                <Trash2 />
                            </Button>
                        </div>
                    </div>
                    <FieldGroup
                        fields={fields}
                        values={row ?? {}}
                        onChange={(next) => onChange(rows.map((current, i) => (i === index ? next : current)))}
                        errors={errors}
                        path={`${path}.${index}`}
                    />
                </div>
            ))}
            <Button type="button" variant="outline" size="sm" onClick={() => onChange([...rows, blank()])}>
                <Plus />
                {t('admin.addItem')}
            </Button>
        </div>
    );
}
