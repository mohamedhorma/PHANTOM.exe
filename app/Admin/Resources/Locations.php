<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\MapLocation;
use App\Models\Mission;
use App\Models\WorldMap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** @extends resource<MapLocation> */
class Locations extends Resource
{
    public string $group = 'map';

    public string $icon = 'map-pin';

    protected array $sortable = ['title' => 'slug', 'sort' => 'sort', 'updated_at' => 'updated_at'];

    protected array $searchable = ['slug', 'name'];

    protected array $defaultSort = ['sort', 'asc'];

    protected ?string $uniqueWithin = 'world_map_id';

    public function key(): string
    {
        return 'locations';
    }

    public function model(): string
    {
        return MapLocation::class;
    }

    public function query(): Builder
    {
        return parent::query()->with(['map', 'mission']);
    }

    public function fields(?Model $record): array
    {
        return [
            Field::relation('world_map_id', WorldMap::class)->required()->half(),
            Field::relation('mission_id', Mission::class, query: fn (Builder $q) => $q->orderBy('sort'))->hint('admin.hints.location_mission')->half(),
            Field::text('name')->translatable()->required(),
            Field::slug('slug', 'name')->half(),
            Field::icon('icon')->half(),
            Field::number('x')->required()->between(0, 100, 0.01)->hint('admin.hints.position')->half(),
            Field::number('y')->required()->between(0, 100, 0.01)->half(),
            Field::textarea('description')->translatable(),
            Field::json('zone')->hint('admin.hints.zone'),
            Field::number('sort')->default(0)->half(),
        ];
    }

    public function columns(): array
    {
        return ['title' => 'title', 'map' => 'text', 'mission' => 'text', 'sort' => 'number'];
    }

    public function row(Model $record): array
    {
        return [
            'title' => self::label($record),
            'subtitle' => $record->slug.' · '.$record->x.'% / '.$record->y.'%',
            'map' => self::label($record->map),
            'mission' => $record->mission ? self::label($record->mission) : null,
            'sort' => $record->sort,
        ];
    }

    public function filters(): array
    {
        return [
            'map' => [
                'label' => 'admin.fields.world_map_id',
                'field' => 'world_map_id',
                'options' => WorldMap::query()->orderBy('sort')->get()->mapWithKeys(fn (WorldMap $m) => [(string) $m->id => self::label($m)])->all(),
                'apply' => fn (Builder $q, string $id) => $q->where('world_map_id', $id),
            ],
        ];
    }
}
