import { Card } from '@/components/ui/card';
import { useTrans } from '@/hooks/use-trans';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type ContentBlock, type MediaFile } from '@/types/engine';
import { AlertTriangle, CheckCircle2, Info, Lightbulb, type LucideIcon } from 'lucide-react';
import { type ComponentType } from 'react';

/*
 | Renders content blocks prepared by App\Services\ContentRenderer. Text is
 | already in the reader's language and rich text is sanitized server-side.
 | Add a renderer to `renderers` to support a new block type.
 */

type Data = ContentBlock['data'];

const str = (value: unknown): string | null => (typeof value === 'string' && value !== '' ? value : null);
const list = (value: unknown): Record<string, unknown>[] => (Array.isArray(value) ? value.filter((item) => item && typeof item === 'object') : []);

function RichText({ data }: { data: Data }) {
    const html = str(data.html);

    // Safe: the server sanitizes rich text with an allowlist (App\Support\HtmlSanitizer).
    return html ? <div className="engine-prose" dangerouslySetInnerHTML={{ __html: html }} /> : null;
}

const tones: Record<string, { icon: LucideIcon; className: string }> = {
    info: { icon: Info, className: 'border-primary/30 bg-primary/5' },
    tip: { icon: Lightbulb, className: 'border-amber-500/30 bg-amber-500/5' },
    success: { icon: CheckCircle2, className: 'border-success/30 bg-success/5' },
    warning: { icon: AlertTriangle, className: 'border-destructive/30 bg-destructive/5' },
};

function Callout({ data }: { data: Data }) {
    const tone = tones[str(data.tone) ?? 'info'] ?? tones.info;
    const Icon = tone.icon;

    return (
        <div className={cn('flex gap-3 rounded-lg border p-4 text-sm', tone.className)}>
            <Icon className="mt-0.5 size-4 shrink-0" aria-hidden />
            <div className="space-y-1">
                {str(data.title) && <p className="font-medium">{str(data.title)}</p>}
                <p className="leading-relaxed">{str(data.text)}</p>
            </div>
        </div>
    );
}

function Quote({ data }: { data: Data }) {
    return (
        <figure className="border-primary space-y-2 border-s-4 ps-4">
            <blockquote className="text-lg leading-relaxed italic">{str(data.text)}</blockquote>
            {str(data.author) && <figcaption className="text-muted-foreground text-sm">— {str(data.author)}</figcaption>}
        </figure>
    );
}

function Figure({ media, caption, children }: { media: MediaFile; caption: string | null; children: React.ReactNode }) {
    return (
        <figure className="space-y-2">
            {children}
            {(caption ?? media.alt) && <figcaption className="text-muted-foreground text-center text-sm">{caption ?? media.alt}</figcaption>}
        </figure>
    );
}

function ImageBlock({ data }: { data: Data }) {
    const media = data.media;
    if (!media) return null;

    return (
        <Figure media={media} caption={str(data.caption)}>
            {/* SVG files are only ever shown through <img>, which never runs their scripts. */}
            <img
                src={media.url}
                alt={media.alt}
                width={media.width ?? undefined}
                height={media.height ?? undefined}
                loading="lazy"
                decoding="async"
                className="h-auto w-full rounded-lg border"
            />
        </Figure>
    );
}

function VideoBlock({ data }: { data: Data }) {
    const media = data.media;
    if (!media) return null;

    return (
        <Figure media={media} caption={str(data.caption)}>
            <video src={media.url} controls preload="metadata" className="w-full rounded-lg border" />
        </Figure>
    );
}

function AudioBlock({ data }: { data: Data }) {
    const media = data.media;
    if (!media) return null;

    return (
        <Figure media={media} caption={str(data.caption)}>
            <audio src={media.url} controls preload="metadata" className="w-full" />
        </Figure>
    );
}

function Stats({ data }: { data: Data }) {
    return (
        <dl className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            {list(data.items).map((item, index) => (
                <Card key={index} className="p-4">
                    <dt className="text-muted-foreground text-sm">{str(item.label)}</dt>
                    <dd className="mt-1 text-2xl font-semibold tabular-nums">{String(item.value ?? '')}</dd>
                    {str(item.hint) && <dd className="text-muted-foreground mt-1 text-xs">{str(item.hint)}</dd>}
                </Card>
            ))}
        </dl>
    );
}

function Timeline({ data }: { data: Data }) {
    return (
        <ol className="border-border relative space-y-6 border-s-2 ps-6">
            {list(data.items).map((item, index) => (
                <li key={index} className="relative">
                    <span className="bg-primary ring-background absolute -start-[1.95rem] top-1 size-3 rounded-full ring-4" aria-hidden />
                    {str(item.date) && <p className="text-primary text-xs font-semibold tracking-wide uppercase">{str(item.date)}</p>}
                    <p className="font-medium">{str(item.title)}</p>
                    {str(item.text) && <p className="text-muted-foreground mt-1 text-sm leading-relaxed">{str(item.text)}</p>}
                </li>
            ))}
        </ol>
    );
}

/** Horizontal bars: readable on phones, no chart library needed. */
function Chart({ data }: { data: Data }) {
    const { locale } = useTrans();
    const items = list(data.items).map((item) => ({ label: str(item.label) ?? '', value: Number(item.value) || 0 }));
    const max = Math.max(1, ...items.map((item) => item.value));
    const unit = str(data.unit);

    return (
        <figure className="space-y-3">
            {str(data.title) && <figcaption className="font-medium">{str(data.title)}</figcaption>}
            <ul className="space-y-2">
                {items.map((item) => (
                    <li key={item.label} className="grid grid-cols-[minmax(6rem,30%)_1fr] items-center gap-3 text-sm">
                        <span className="truncate">{item.label}</span>
                        <span className="flex items-center gap-2">
                            <span className="bg-muted h-3 flex-1 overflow-hidden rounded-full">
                                <span className="bg-primary block h-full rounded-full" style={{ width: `${(item.value / max) * 100}%` }} />
                            </span>
                            <span className="w-16 shrink-0 text-end tabular-nums">
                                {formatNumber(item.value, locale)}
                                {unit && ` ${unit}`}
                            </span>
                        </span>
                    </li>
                ))}
            </ul>
        </figure>
    );
}

const renderers: Record<string, ComponentType<{ data: Data }>> = {
    rich_text: RichText,
    callout: Callout,
    quote: Quote,
    image: ImageBlock,
    video: VideoBlock,
    audio: AudioBlock,
    stats: Stats,
    timeline: Timeline,
    chart: Chart,
};

export function ContentBlocks({ blocks, className }: { blocks: ContentBlock[]; className?: string }) {
    return (
        <div className={cn('space-y-6', className)}>
            {blocks.map((block) => {
                const Renderer = renderers[block.type];

                return Renderer ? <Renderer key={block.id} data={block.data} /> : null;
            })}
        </div>
    );
}
