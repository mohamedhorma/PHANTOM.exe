import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useTrans } from '@/hooks/use-trans';
import { HttpError, requestJson } from '@/lib/http';
import { cn } from '@/lib/utils';
import { type Paginated } from '@/types';
import { type MediaItem } from '@/types/admin';
import { FileAudio, FileText, FileVideo, ImageOff, LoaderCircle, Search, Upload, X } from 'lucide-react';
import { createContext, useCallback, useContext, useEffect, useRef, useState } from 'react';

/** Media already known to the form, so chosen files show a preview. */
const MediaCache = createContext<{ items: Record<number, MediaItem>; remember: (item: MediaItem) => void }>({
    items: {},
    remember: () => undefined,
});

export function MediaCacheProvider({ initial, children }: { initial: Record<number, MediaItem>; children: React.ReactNode }) {
    const [items, setItems] = useState(initial);
    const remember = useCallback((item: MediaItem) => setItems((prev) => ({ ...prev, [item.id]: item })), []);

    return <MediaCache.Provider value={{ items, remember }}>{children}</MediaCache.Provider>;
}

export function MediaThumb({ item, className }: { item: MediaItem | undefined; className?: string }) {
    const Icon = !item ? ImageOff : item.type === 'video' ? FileVideo : item.type === 'audio' ? FileAudio : FileText;
    const isImage = item?.url && (item.type === 'image' || item.type === 'svg');

    return (
        <div className={cn('bg-muted flex items-center justify-center overflow-hidden rounded-md', className)}>
            {isImage ? (
                <img src={item.url!} alt="" className="size-full object-cover" loading="lazy" />
            ) : (
                <Icon className="text-muted-foreground size-6" aria-hidden />
            )}
        </div>
    );
}

interface MediaPickerProps {
    id: string;
    value: number | null;
    onChange: (value: number | null) => void;
    types?: string[];
    invalid?: boolean;
}

/** Choose a file from the media library, or upload one, without leaving the form. */
export function MediaPicker({ id, value, onChange, types = [], invalid }: MediaPickerProps) {
    const { t } = useTrans();
    const { items, remember } = useContext(MediaCache);
    const [open, setOpen] = useState(false);
    const selected = value ? items[value] : undefined;

    return (
        <div className={cn('flex items-center gap-3 rounded-md border p-2', invalid && 'border-destructive')}>
            <MediaThumb item={selected} className="size-14 shrink-0" />
            <div className="min-w-0 flex-1 text-sm">
                {value ? (
                    <p className="truncate">{selected?.name ?? `#${value}`}</p>
                ) : (
                    <p className="text-muted-foreground">{t('admin.media.none')}</p>
                )}
                {types.length > 0 && (
                    <p className="text-muted-foreground text-xs">{types.map((type) => t(`admin.media.types.${type}`)).join(', ')}</p>
                )}
            </div>
            <Button id={id} type="button" variant="outline" size="sm" onClick={() => setOpen(true)}>
                {t('admin.media.choose')}
            </Button>
            {value && (
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    className="size-8"
                    onClick={() => onChange(null)}
                    aria-label={t('admin.media.remove')}
                >
                    <X />
                </Button>
            )}

            <MediaLibraryDialog
                open={open}
                onOpenChange={setOpen}
                types={types}
                onSelect={(item) => {
                    remember(item);
                    onChange(item.id);
                    setOpen(false);
                }}
            />
        </div>
    );
}

interface MediaLibraryDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    types: string[];
    onSelect: (item: MediaItem) => void;
}

function MediaLibraryDialog({ open, onOpenChange, types, onSelect }: MediaLibraryDialogProps) {
    const { t } = useTrans();
    const [search, setSearch] = useState('');
    const [page, setPage] = useState<Paginated<MediaItem> | null>(null);
    const [loading, setLoading] = useState(false);
    const [uploading, setUploading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const fileInput = useRef<HTMLInputElement>(null);
    // A stable key: callers pass a new array on every render.
    const typeKey = types.join(',');

    const load = useCallback(
        async (pageNumber = 1) => {
            const params = new URLSearchParams({ page: String(pageNumber) });
            if (search) params.set('search', search);
            typeKey
                .split(',')
                .filter(Boolean)
                .forEach((type) => params.append('type[]', type));

            setLoading(true);
            try {
                const result = await requestJson<Paginated<MediaItem>>(`${route('admin.media.index')}?${params}`);
                setPage((prev) => (pageNumber > 1 && prev ? { ...result, data: [...prev.data, ...result.data] } : result));
            } catch {
                setError(t('admin.media.loadFailed'));
            } finally {
                setLoading(false);
            }
        },
        [search, typeKey, t],
    );

    useEffect(() => {
        if (!open) return;
        const timer = setTimeout(() => load(1), search ? 300 : 0);
        return () => clearTimeout(timer);
    }, [open, search, load]);

    const upload = async (files: FileList | null) => {
        if (!files?.length) return;
        const body = new FormData();
        Array.from(files).forEach((file) => body.append('files[]', file));
        types.forEach((type) => body.append('types[]', type));

        setUploading(true);
        setError(null);
        try {
            const result = await requestJson<{ data: MediaItem[] }>(route('admin.media.store'), { method: 'POST', body });
            if (result.data.length === 1) {
                onSelect(result.data[0]);
            } else {
                await load(1);
            }
        } catch (e) {
            setError(e instanceof HttpError ? (Object.values(e.errors)[0]?.[0] ?? e.message) : t('admin.media.uploadFailed'));
        } finally {
            setUploading(false);
            if (fileInput.current) fileInput.current.value = '';
        }
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-3xl">
                <DialogTitle>{t('admin.media.choose')}</DialogTitle>
                <DialogDescription>{t('admin.media.pickerHelp')}</DialogDescription>

                <div className="flex flex-col gap-2 sm:flex-row">
                    <div className="relative flex-1">
                        <Search className="text-muted-foreground pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2" />
                        <Input
                            type="search"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder={t('common.search')}
                            className="ps-9"
                        />
                    </div>
                    <input
                        ref={fileInput}
                        type="file"
                        multiple
                        className="sr-only"
                        onChange={(e) => upload(e.target.files)}
                        aria-label={t('admin.media.upload')}
                    />
                    <Button type="button" onClick={() => fileInput.current?.click()} disabled={uploading}>
                        {uploading ? <LoaderCircle className="animate-spin" /> : <Upload />}
                        {t('admin.media.upload')}
                    </Button>
                </div>

                {error && <p className="text-destructive text-sm">{error}</p>}

                {page && page.data.length === 0 && !loading ? (
                    <p className="text-muted-foreground py-8 text-center text-sm">{t('admin.media.empty')}</p>
                ) : (
                    <div className="grid grid-cols-3 gap-2 sm:grid-cols-5">
                        {page?.data.map((item) => (
                            <button
                                key={item.id}
                                type="button"
                                onClick={() => onSelect(item)}
                                className="group focus-visible:ring-ring space-y-1 rounded-md text-start focus-visible:ring-2 focus-visible:outline-none"
                            >
                                <MediaThumb item={item} className="group-hover:ring-primary aspect-square w-full ring-offset-2 group-hover:ring-2" />
                                <span className="block truncate text-xs">{item.name}</span>
                            </button>
                        ))}
                    </div>
                )}

                {loading && <LoaderCircle className="text-muted-foreground mx-auto size-5 animate-spin" />}
                {page && page.current_page < page.last_page && !loading && (
                    <Button type="button" variant="outline" onClick={() => load(page.current_page + 1)}>
                        {t('admin.media.more')}
                    </Button>
                )}
            </DialogContent>
        </Dialog>
    );
}
