<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Character;
use Illuminate\Database\Eloquent\Model;

/** Story characters, referenced by slug in scene lines. @extends Resource<Character> */
class Characters extends Resource
{
    public string $group = 'story';

    public string $icon = 'user-round';

    protected array $sortable = ['title' => 'slug', 'updated_at' => 'updated_at'];

    protected array $searchable = ['slug', 'name'];

    public function key(): string
    {
        return 'characters';
    }

    public function model(): string
    {
        return Character::class;
    }

    public function fields(?Model $record): array
    {
        return [
            Field::text('name')->translatable()->required(),
            Field::slug('slug', 'name')->half(),
            Field::color('color')->half(),
            Field::media('avatar_media_id', ['image', 'svg']),
        ];
    }

    public function columns(): array
    {
        return ['title' => 'title', 'updated_at' => 'date'];
    }

    public function row(Model $record): array
    {
        return ['title' => self::label($record), 'subtitle' => $record->slug, 'updated_at' => $record->updated_at?->toIso8601String()];
    }
}
