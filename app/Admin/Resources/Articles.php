<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

/** @extends resource<Article> */
class Articles extends Resource
{
    public string $icon = 'newspaper';

    public bool $blocks = true;

    protected array $sortable = ['title' => 'slug', 'published_at' => 'published_at', 'updated_at' => 'updated_at'];

    protected array $searchable = ['slug', 'title', 'excerpt'];

    public function key(): string
    {
        return 'articles';
    }

    public function model(): string
    {
        return Article::class;
    }

    public function query(): Builder
    {
        return parent::query()->with('category');
    }

    public function fields(?Model $record): array
    {
        return [
            Field::text('title')->translatable()->required(),
            Field::slug()->half(),
            Field::relation('category_id', Category::class)->half(),
            Field::textarea('excerpt')->translatable(),
            Field::media('cover_media_id'),
            ...self::publishing(),
        ];
    }

    public function columns(): array
    {
        return ['title' => 'title', 'category' => 'text', 'status' => 'status', 'published_at' => 'date'];
    }

    public function row(Model $record): array
    {
        return [
            'title' => self::label($record),
            'subtitle' => $record->slug,
            'category' => $record->category ? self::label($record->category) : null,
            'status' => $record->status->value,
            'published_at' => $record->published_at?->toIso8601String(),
        ];
    }

    public function filters(): array
    {
        return [
            'status' => $this->statusFilter(),
            'category' => [
                'label' => 'admin.fields.category_id',
                'field' => 'category_id',
                'options' => Category::query()->get()->mapWithKeys(fn (Category $c) => [(string) $c->id => self::label($c)])->all(),
                'apply' => fn (Builder $q, string $id) => $q->where('category_id', $id),
            ],
        ];
    }

    public function publicUrl(Model $record): ?string
    {
        return $record->isPublished() && Route::has('portal.show') ? route('portal.show', $record, false) : null;
    }

    protected function saved(Model $record, array $input, bool $created): void
    {
        if ($created && $record->author_id === null) {
            $record->forceFill(['author_id' => auth()->id()])->save();
        }
    }
}
