<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Story;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

/** @extends resource<Story> */
class Stories extends Resource
{
    public string $group = 'story';

    public string $icon = 'book-open';

    protected array $sortable = ['title' => 'slug', 'sort' => 'sort', 'updated_at' => 'updated_at'];

    protected array $searchable = ['slug', 'title'];

    protected array $defaultSort = ['sort', 'asc'];

    public function key(): string
    {
        return 'stories';
    }

    public function model(): string
    {
        return Story::class;
    }

    public function query(): Builder
    {
        return parent::query()->withCount(['scenes', 'chapters']);
    }

    public function fields(?Model $record): array
    {
        return [
            Field::text('title')->translatable()->required(),
            Field::slug()->half(),
            Field::select('start_scene', fn () => $record
                ? $record->scenes()->orderBy('sort')->pluck('key')->map(fn (string $key) => ['value' => $key, 'label' => $key])->all()
                : [])->hint('admin.hints.start_scene')->half(),
            Field::textarea('description')->translatable(),
            Field::media('cover_media_id'),
            Field::number('xp_reward')->between(0, 100000)->default(0)->half(),
            Field::number('sort')->default(0)->half(),
            ...self::publishing(),
        ];
    }

    public function columns(): array
    {
        return ['title' => 'title', 'chapters' => 'number', 'scenes' => 'number', 'status' => 'status', 'sort' => 'number'];
    }

    public function row(Model $record): array
    {
        return [
            'title' => self::label($record),
            'subtitle' => $record->slug,
            'chapters' => $record->chapters_count,
            'scenes' => $record->scenes_count,
            'status' => $record->status->value,
            'sort' => $record->sort,
        ];
    }

    public function filters(): array
    {
        return ['status' => $this->statusFilter()];
    }

    public function links(Model $record): array
    {
        return [
            ['label' => Field::ui('admin.resources.chapters.title'), 'url' => route('admin.resources.index', ['resource' => 'chapters', 'filter' => ['story' => $record->id]], false)],
            ['label' => Field::ui('admin.resources.scenes.title'), 'url' => route('admin.resources.index', ['resource' => 'scenes', 'filter' => ['story' => $record->id]], false)],
        ];
    }

    public function publicUrl(Model $record): ?string
    {
        return $record->isPublished() && Route::has('story.show') ? route('story.show', $record, false) : null;
    }
}
