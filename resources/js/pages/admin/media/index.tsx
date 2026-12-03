import { MediaThumb } from '@/components/admin/media-picker';
import { TranslatableInput } from '@/components/admin/translatable-input';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { SimplePagination } from '@/components/simple-pagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useDebouncedCallback } from '@/hooks/use-debounced-callback';
import { useFilters } from '@/hooks/use-filters';
import { useTrans } from '@/hooks/use-trans';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type Paginated } from '@/types';
import { type MediaItem } from '@/types/admin';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Copy, ImageIcon, LoaderCircle, Search, Trash2, Upload } from 'lucide-react';
import { useRef, useState } from 'react';

interface MediaPageProps {
    media: Paginated<MediaItem>;
    query: { search: string; type: string | null };
    types: { value: string; label: string; max_kb: number }[];
}

function formatSize(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${Math.round(bytes / 102.4) / 10} KB`;
    return `${Math.round(bytes / (1024 * 102.4)) / 10} MB`;
}

export default function MediaIndex({ media, query, types }: MediaPageProps) {
    const { t } = useTrans();
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const [selected, setSelected] = useState<MediaItem | null>(null);
    const [uploading, setUploading] = useState(false);
    const [search, setSearch] = useState(query.search);
    const fileInput = useRef<HTMLInputElement>(null);

    const breadcrumbs: BreadcrumbItem[] = [{ title: t('nav.media'), href: route('admin.media.index') }];
    const filters = { search: query.search || undefined, 'type[]': query.type ?? undefined };
    const apply = useFilters(route('admin.media.index'), filters);
    const applySearch = useDebouncedCallback((value: string) => apply({ search: value || undefined }), 300);

    const upload = (files: FileList | null) => {
        if (!files?.length) return;
        router.post(
            route('admin.media.store'),
            { files: Array.from(files) },
            {
                forceFormData: true,
                preserveScroll: true,
                onStart: () => setUploading(true),
                onFinish: () => {
                    setUploading(false);
                    if (fileInput.current) fileInput.current.value = '';
                },
            },
        );
    };

    const uploadErrors = Object.entries(errors ?? {})
        .filter(([key]) => key.startsWith('files'))
        .map(([, message]) => message);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={t('nav.media')} />

            <div className="space-y-6 p-4 md:p-6">
                <PageHeader
                    title={t('nav.media')}
                    description={t('admin.media.description')}
                    actions={
                        <>
                            <input
                                ref={fileInput}
                                type="file"
                                multiple
                                className="sr-only"
                                onChange={(e) => upload(e.target.files)}
                                aria-label={t('admin.media.upload')}
                            />
                            <Button onClick={() => fileInput.current?.click()} disabled={uploading}>
                                {uploading ? <LoaderCircle className="animate-spin" /> : <Upload />}
                                {t('admin.media.upload')}
                            </Button>
                        </>
                    }
                />

                {uploadErrors.length > 0 && (
                    <div className="border-destructive/40 bg-destructive/5 text-destructive rounded-md border px-4 py-3 text-sm" role="alert">
                        {uploadErrors.map((message, index) => (
                            <p key={index}>{message}</p>
                        ))}
                    </div>
                )}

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
                            placeholder={t('common.search')}
                            aria-label={t('common.search')}
                            className="ps-9"
                        />
                    </div>
                    <div className="flex flex-wrap gap-1" role="group" aria-label={t('admin.fields.type')}>
                        {[{ value: '', label: t('common.all') }, ...types].map((type) => (
                            <Button
                                key={type.value}
                                size="sm"
                                variant={(query.type ?? '') === type.value ? 'default' : 'outline'}
                                aria-pressed={(query.type ?? '') === type.value}
                                onClick={() => apply({ 'type[]': type.value || undefined })}
                            >
                                {type.label}
                            </Button>
                        ))}
                    </div>
                </div>

                {media.data.length === 0 ? (
                    <EmptyState
                        icon={ImageIcon}
                        title={t('admin.media.empty')}
                        description={t('admin.media.limits', {
                            list: types.map((type) => `${type.label} ${Math.round(type.max_kb / 1024)} MB`).join(' · '),
                        })}
                    />
                ) : (
                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                        {media.data.map((item) => (
                            <button
                                key={item.id}
                                type="button"
                                onClick={() => setSelected(item)}
                                className="group focus-visible:ring-ring space-y-1.5 rounded-lg text-start focus-visible:ring-2 focus-visible:outline-none"
                            >
                                <MediaThumb item={item} className="group-hover:ring-primary aspect-square w-full ring-offset-2 group-hover:ring-2" />
                                <span className="block truncate text-sm">{item.name}</span>
                                <span className="text-muted-foreground block text-xs">
                                    {t(`admin.media.types.${item.type}`)} · {formatSize(item.size)}
                                </span>
                            </button>
                        ))}
                    </div>
                )}

                <SimplePagination
                    currentPage={media.current_page}
                    lastPage={media.last_page}
                    prevUrl={media.prev_page_url ?? null}
                    nextUrl={media.next_page_url ?? null}
                />
            </div>

            {selected && <MediaDetails key={selected.id} item={selected} onClose={() => setSelected(null)} />}
        </AppLayout>
    );
}

function MediaDetails({ item, onClose }: { item: MediaItem; onClose: () => void }) {
    const { t, locale } = useTrans();
    const form = useForm({ alt: item.alt });
    const [confirming, setConfirming] = useState(false);
    const [copied, setCopied] = useState(false);
    const [deleting, setDeleting] = useState(false);

    const copy = async () => {
        if (!item.url) return;
        await navigator.clipboard.writeText(new URL(item.url, window.location.origin).toString());
        setCopied(true);
    };

    return (
        <>
            <Dialog open onOpenChange={(open) => !open && onClose()}>
                <DialogContent className="sm:max-w-xl">
                    <DialogTitle className="truncate pe-6">{item.name}</DialogTitle>
                    <DialogDescription>
                        {t(`admin.media.types.${item.type}`)} · {formatSize(item.size)}
                        {item.width && item.height ? ` · ${item.width}×${item.height}` : ''} · {formatDate(item.created_at, locale)}
                    </DialogDescription>

                    {item.url && (item.type === 'image' || item.type === 'svg') ? (
                        <img src={item.url} alt="" className="bg-muted max-h-72 w-full rounded-md object-contain" />
                    ) : item.url && item.type === 'video' ? (
                        <video src={item.url} controls className="max-h-72 w-full rounded-md" />
                    ) : item.url && item.type === 'audio' ? (
                        <audio src={item.url} controls className="w-full" />
                    ) : (
                        <MediaThumb item={item} className="h-32 w-full" />
                    )}

                    <form
                        id="media-alt"
                        className="grid gap-2"
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.put(route('admin.media.update', item.id), { preserveScroll: true, onSuccess: onClose });
                        }}
                    >
                        <Label htmlFor="media-alt-input">{t('admin.fields.alt')}</Label>
                        <TranslatableInput id="media-alt-input" value={form.data.alt} onChange={(alt) => form.setData('alt', alt)} />
                        <p className="text-muted-foreground text-xs">{t('admin.hints.alt')}</p>
                        <InputError message={form.errors.alt} />
                    </form>

                    <DialogFooter className="gap-2 sm:justify-between">
                        <div className="flex gap-2">
                            <Button type="button" variant="outline" size="sm" onClick={copy} disabled={!item.url}>
                                <Copy />
                                {copied ? t('admin.media.copied') : t('admin.media.copyUrl')}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                className={cn('hover:text-destructive')}
                                onClick={() => setConfirming(true)}
                            >
                                <Trash2 />
                                {t('common.delete')}
                            </Button>
                        </div>
                        <Button type="submit" form="media-alt" disabled={form.processing}>
                            {form.processing && <LoaderCircle className="animate-spin" />}
                            {t('common.save')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                open={confirming}
                onOpenChange={setConfirming}
                onConfirm={() =>
                    router.delete(route('admin.media.destroy', item.id), {
                        preserveScroll: true,
                        onStart: () => setDeleting(true),
                        onFinish: () => {
                            setDeleting(false);
                            onClose();
                        },
                    })
                }
                title={t('admin.deleteTitle', { name: item.name })}
                description={t('admin.media.deleteConfirm')}
                confirmText={t('common.delete')}
                destructive
                processing={deleting}
            />
        </>
    );
}
