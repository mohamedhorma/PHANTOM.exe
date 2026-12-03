<?php

namespace App\Services;

use App\Models\ContentBlock;
use App\Models\Media;
use App\Support\HtmlSanitizer;
use App\Support\Localized;
use Illuminate\Support\Collection;

/**
 * Turns stored content blocks into what the page renders: text in the
 * current language, media as URLs, rich text sanitized. Used by pages,
 * articles and reading missions alike.
 *
 * Block types: rich_text {html}, callout {tone, text}, quote {text, author},
 * image {media_id, caption}, video {media_id, caption}, audio {media_id, caption},
 * stats {items: [{label, value, hint}]}, timeline {items: [{date, title, text}]},
 * chart {title, unit, items: [{label, value}]}. Unknown types pass through.
 */
class ContentRenderer
{
    /**
     * @param  iterable<ContentBlock>  $blocks
     * @return list<array{id: int, type: string, data: array<string, mixed>}>
     */
    public function blocks(iterable $blocks): array
    {
        $blocks = collect($blocks);
        $media = $this->mediaFor($blocks);

        return $blocks
            ->map(fn (ContentBlock $block) => [
                'id' => $block->id,
                'type' => $block->type,
                'data' => $this->data($block->type, $block->data ?? [], $media),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  Collection<int, Media>  $media
     * @return array<string, mixed>
     */
    private function data(string $type, array $data, Collection $media): array
    {
        $resolved = Localized::resolve($data);

        if ($type === 'rich_text') {
            $resolved['html'] = HtmlSanitizer::clean(is_string($resolved['html'] ?? null) ? $resolved['html'] : null);
        }

        if (array_key_exists('media_id', $resolved)) {
            $resolved['media'] = $media->get($resolved['media_id'])?->present();
            unset($resolved['media_id']);
        }

        return $resolved;
    }

    /**
     * @param  Collection<int, ContentBlock>  $blocks
     * @return Collection<int, Media>
     */
    private function mediaFor(Collection $blocks): Collection
    {
        $ids = $blocks->map(fn (ContentBlock $block) => $block->data['media_id'] ?? null)->filter()->unique();

        return $ids->isEmpty() ? collect() : Media::query()->whereIn('id', $ids)->get()->keyBy('id');
    }
}
