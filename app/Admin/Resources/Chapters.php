<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Story;
use App\Models\StoryChapter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** @extends resource<StoryChapter> */
class Chapters extends Resource
{
    public string $group = 'story';

    public string $icon = 'list-ordered';

    protected array $sortable = ['sort' => 'sort', 'updated_at' => 'updated_at'];

    protected array $searchable = ['title'];

    protected array $defaultSort = ['sort', 'asc'];

    public function key(): string
    {
        return 'chapters';
    }

    public function model(): string
    {
        return StoryChapter::class;
    }

    public function query(): Builder
    {
        return parent::query()->with('story')->withCount('scenes');
    }

    public function fields(?Model $record): array
    {
        return [
            Field::relation('story_id', Story::class)->required()->half(),
            Field::number('sort')->default(0)->half(),
            Field::text('title')->translatable()->required(),
        ];
    }

    public function columns(): array
    {
        return ['title' => 'title', 'story' => 'text', 'scenes' => 'number', 'sort' => 'number'];
    }

    public function row(Model $record): array
    {
        return ['title' => self::label($record), 'story' => self::label($record->story), 'scenes' => $record->scenes_count, 'sort' => $record->sort];
    }

    public function filters(): array
    {
        return ['story' => Scenes::storyFilter()];
    }
}
