<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** @extends resource<Category> */
class Categories extends Resource
{
    public string $icon = 'folder';

    protected array $sortable = ['title' => 'slug', 'sort' => 'sort', 'updated_at' => 'updated_at'];

    protected array $searchable = ['slug', 'name'];

    protected array $defaultSort = ['sort', 'asc'];

    public function key(): string
    {
        return 'categories';
    }

    public function model(): string
    {
        return Category::class;
    }

    public function query(): Builder
    {
        return parent::query()->with('parent')->withCount('articles');
    }

    public function fields(?Model $record): array
    {
        return [
            Field::text('name')->translatable()->required(),
            Field::slug('slug', 'name')->half(),
            Field::number('sort')->default(0)->half(),
            Field::relation('parent_id', Category::class, query: fn (Builder $q) => $q->when($record, fn (Builder $q) => $q->whereKeyNot($record->getKey()))),
            Field::textarea('description')->translatable(),
        ];
    }

    public function columns(): array
    {
        return ['title' => 'title', 'parent' => 'text', 'articles' => 'number', 'sort' => 'number'];
    }

    public function row(Model $record): array
    {
        return [
            'title' => self::label($record),
            'subtitle' => $record->slug,
            'parent' => $record->parent ? self::label($record->parent) : null,
            'articles' => $record->articles_count,
            'sort' => $record->sort,
        ];
    }

    protected function check(array $input, Model $record): array
    {
        // A category cannot sit below one of its own descendants.
        $parent = isset($input['parent_id']) ? Category::query()->find($input['parent_id']) : null;
        for ($guard = 0; $parent && $record->exists && $guard < 50; $guard++, $parent = $parent->parent) {
            if ($parent->is($record)) {
                return ['parent_id' => Field::ui('admin.errors.cycle')];
            }
        }

        return [];
    }
}
