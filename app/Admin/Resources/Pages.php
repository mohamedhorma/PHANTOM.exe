<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Page;
use Illuminate\Database\Eloquent\Model;

/** @extends resource<Page> */
class Pages extends Resource
{
    public string $icon = 'file-text';

    public bool $blocks = true;

    protected array $sortable = ['title' => 'slug', 'sort' => 'sort', 'updated_at' => 'updated_at'];

    protected array $searchable = ['slug', 'title'];

    protected array $defaultSort = ['sort', 'asc'];

    public function key(): string
    {
        return 'pages';
    }

    public function model(): string
    {
        return Page::class;
    }

    public function fields(?Model $record): array
    {
        return [
            Field::text('title')->translatable()->required(),
            Field::slug()->half(),
            Field::number('sort')->default(0)->half(),
            Field::textarea('excerpt')->translatable(),
            Field::media('cover_media_id'),
            ...self::publishing(),
        ];
    }

    public function columns(): array
    {
        return ['title' => 'title', 'status' => 'status', 'sort' => 'number', 'updated_at' => 'date'];
    }

    public function row(Model $record): array
    {
        return ['title' => self::label($record), 'subtitle' => '/pages/'.$record->slug, 'status' => $record->status->value, 'sort' => $record->sort, 'updated_at' => $record->updated_at?->toIso8601String()];
    }

    public function filters(): array
    {
        return ['status' => $this->statusFilter()];
    }

    public function publicUrl(Model $record): ?string
    {
        return $record->isPublished() ? route('pages.show', $record, false) : null;
    }
}
