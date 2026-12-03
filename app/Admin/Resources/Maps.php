<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\WorldMap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

/** @extends resource<WorldMap> */
class Maps extends Resource
{
    public string $group = 'map';

    public string $icon = 'map';

    protected array $sortable = ['title' => 'slug', 'sort' => 'sort', 'updated_at' => 'updated_at'];

    protected array $searchable = ['slug', 'title'];

    protected array $defaultSort = ['sort', 'asc'];

    public function key(): string
    {
        return 'maps';
    }

    public function model(): string
    {
        return WorldMap::class;
    }

    public function query(): Builder
    {
        return parent::query()->withCount('locations');
    }

    public function fields(?Model $record): array
    {
        return [
            Field::text('title')->translatable()->required(),
            Field::slug()->half(),
            Field::number('sort')->default(0)->half(),
            Field::textarea('description')->translatable(),
            Field::media('background_media_id', ['image', 'svg'])->hint('admin.hints.map_background'),
            Field::number('width')->between(1, 10000)->default(1600)->half(),
            Field::number('height')->between(1, 10000)->default(1000)->half(),
            ...self::publishing(),
        ];
    }

    public function columns(): array
    {
        return ['title' => 'title', 'locations' => 'number', 'status' => 'status', 'sort' => 'number'];
    }

    public function row(Model $record): array
    {
        return ['title' => self::label($record), 'subtitle' => $record->slug, 'locations' => $record->locations_count, 'status' => $record->status->value, 'sort' => $record->sort];
    }

    public function filters(): array
    {
        return ['status' => $this->statusFilter()];
    }

    public function links(Model $record): array
    {
        return [['label' => Field::ui('admin.resources.locations.title'), 'url' => route('admin.resources.index', ['resource' => 'locations', 'filter' => ['map' => $record->id]], false)]];
    }

    public function publicUrl(Model $record): ?string
    {
        return $record->isPublished() && Route::has('map.show') ? route('map.show', $record, false) : null;
    }
}
