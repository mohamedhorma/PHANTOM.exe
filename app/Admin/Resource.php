<?php

namespace App\Admin;

use App\Models\ContentBlock;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Describes one kind of content for the generic admin screens: its form
 * fields, list columns, search and filters. Register it in
 * config('engine.admin_resources'); the routes and pages are shared.
 *
 * @template TModel of Model
 */
abstract class Resource
{
    /** URL segment and translation key (admin.resources.{key}). */
    abstract public function key(): string;

    /** @return class-string<TModel> */
    abstract public function model(): string;

    /**
     * @param  TModel|null  $record  the record being edited (null when creating)
     * @return list<Field>
     */
    abstract public function fields(?Model $record): array;

    /**
     * List columns: key => display type (title, text, badge, status, number, date).
     *
     * @return array<string, string>
     */
    abstract public function columns(): array;

    /**
     * One list row; values are display-ready (text already translated).
     *
     * @param  TModel  $record
     * @return array<string, mixed>
     */
    abstract public function row(Model $record): array;

    /** Overview section: content, missions, story or map. */
    public string $group = 'content';

    public string $icon = 'file-text';

    /** Pages and articles carry ordered content blocks. */
    public bool $blocks = false;

    /** Column => database column for sorting. @var array<string, string> */
    protected array $sortable = ['updated_at' => 'updated_at'];

    /** @var array{0: string, 1: 'asc'|'desc'} */
    protected array $defaultSort = ['id', 'desc'];

    /** Columns searched with LIKE (translatable JSON columns work too). @var list<string> */
    protected array $searchable = ['slug'];

    /** Slug-type fields are unique within this column's value (e.g. a scene key per story). */
    protected ?string $uniqueWithin = null;

    public function ability(): string
    {
        return 'manage-content';
    }

    /** @return Builder<TModel> */
    public function query(): Builder
    {
        return $this->model()::query();
    }

    /**
     * List filters: key => [label key, options (value => label), apply(query, value)],
     * plus the form field it presets when creating from the filtered list.
     *
     * @return array<string, array{label: string, options: array<string, string>, apply: Closure, field?: string}>
     */
    public function filters(): array
    {
        return [];
    }

    /**
     * Shortcuts shown on a list row (e.g. a story's scenes).
     *
     * @param  TModel  $record
     * @return list<array{label: string, url: string}>
     */
    public function links(Model $record): array
    {
        return [];
    }

    /**
     * Where players see the record, when it has a page of its own.
     *
     * @param  TModel  $record
     */
    public function publicUrl(Model $record): ?string
    {
        return null;
    }

    /**
     * Checks across fields, run after the field rules: path => message.
     *
     * @param  array<string, mixed>  $input
     * @param  TModel  $record
     * @return array<string, string>
     */
    protected function check(array $input, Model $record): array
    {
        return [];
    }

    /**
     * Called inside the save transaction.
     *
     * @param  TModel  $record
     * @param  array<string, mixed>  $input
     */
    protected function saved(Model $record, array $input, bool $created): void {}

    // ----- Shared behaviour --------------------------------------------------------------

    /** @return Builder<TModel> */
    public function listQuery(array $query): Builder
    {
        $builder = $this->query();

        if (filled($search = $query['search'] ?? null)) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $builder->where(fn (Builder $q) => collect($this->searchable)->each(fn (string $column) => $q->orWhere($column, 'like', $like)));
        }

        foreach ($this->filters() as $key => $filter) {
            $value = $query['filter'][$key] ?? null;
            if (filled($value) && array_key_exists((string) $value, $filter['options'])) {
                ($filter['apply'])($builder, $value);
            }
        }

        $sort = $this->sortable[$query['sort'] ?? ''] ?? null;

        return $sort
            ? $builder->orderBy($sort, ($query['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc')->orderBy('id')
            : $builder->orderBy(...$this->defaultSort);
    }

    /**
     * @return list<string>
     */
    public function sortableColumns(): array
    {
        return array_keys($this->sortable);
    }

    /**
     * Fields including the content blocks editor.
     *
     * @return list<Field>
     */
    public function formFields(?Model $record): array
    {
        return $this->blocks ? [...$this->fields($record), Blocks::field()] : $this->fields($record);
    }

    /**
     * Current values as the form edits them (defaults for a new record).
     *
     * @return array<string, mixed>
     */
    public function values(?Model $record): array
    {
        $attributes = $record ? $record->attributesToArray() : [];
        $values = [];

        foreach ($this->formFields($record) as $field) {
            $stored = match (true) {
                $record === null => null,
                $field->name === 'blocks' => $record->blocks->map(fn (ContentBlock $block) => ['type' => $block->type, 'data' => $block->data])->all(),
                $field->type === 'multiselect' && $field->model !== null => $record->{$field->name}()->pluck($record->{$field->name}()->getRelated()->getQualifiedKeyName())->all(),
                default => $record->getAttribute($field->name),
            };

            $values[$field->name] = $field->present($stored, $attributes);
        }

        return $values;
    }

    /**
     * Validate the submitted form and save it.
     *
     * @param  TModel  $record  a new or existing record
     * @param  array<string, mixed>  $input
     * @return TModel
     */
    public function save(Model $record, array $input): Model
    {
        $fields = $this->formFields($record->exists ? $record : null);
        $input = $this->fillSlugs($fields, $input, $record);

        $rules = [];
        foreach ($fields as $field) {
            $rules += $field->validation($field->name, $input[$field->name] ?? null, $input);
            if ($field->type === 'slug') {
                $rules[$field->name][] = $this->uniqueRule($field->name, $input, $record);
            }
        }

        $validator = Validator::make($input, $rules, [], $this->attributeNames($fields, array_keys($rules)));
        $validator->after(function ($validator) use ($input, $record) {
            if ($validator->errors()->isEmpty()) {
                foreach ($this->check($input, $record) as $path => $message) {
                    $validator->errors()->add($path, $message);
                }
            }
        });
        $validator->validate();

        return DB::transaction(function () use ($record, $fields, $input) {
            $later = [];

            foreach ($fields as $field) {
                $value = $field->normalize($input[$field->name] ?? null, $input);

                if ($field->name === 'blocks' || ($field->type === 'multiselect' && $field->model !== null)) {
                    $later[$field->name] = $value;
                } else {
                    $record->setAttribute($field->name, $value);
                }
            }

            $created = ! $record->exists;
            $record->save();

            foreach ($later as $name => $value) {
                if ($name === 'blocks') {
                    $record->blocks()->delete();
                    $record->blocks()->createMany(collect($value ?? [])->values()->map(fn (array $block, int $index) => [
                        'type' => $block['type'],
                        'data' => $block['data'] ?? [],
                        'sort' => $index + 1,
                    ])->all());
                } else {
                    $record->{$name}()->sync($value ?? []);
                }
            }

            $this->saved($record, $input, $created);

            return $record;
        });
    }

    /**
     * Empty slugs are generated from their source field, with a numeric
     * suffix when the plain slug is taken.
     *
     * @param  list<Field>  $fields
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function fillSlugs(array $fields, array $input, Model $record): array
    {
        foreach ($fields as $field) {
            if ($field->type !== 'slug' || filled($input[$field->name] ?? null)) {
                continue;
            }

            $base = Str::slug((string) collect((array) ($input[$field->from] ?? []))->first(fn ($text) => filled($text)));
            if ($base === '') {
                continue; // left empty: the required rule reports it
            }

            $slug = $base;
            for ($i = 2; $this->slugTaken($field->name, $slug, $input, $record); $i++) {
                $slug = "{$base}-{$i}";
            }
            $input[$field->name] = $slug;
        }

        return $input;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function slugTaken(string $column, string $slug, array $input, Model $record): bool
    {
        return $this->model()::query()
            ->where($column, $slug)
            ->when($this->uniqueWithin, fn (Builder $q, string $scope) => $q->where($scope, $input[$scope] ?? null))
            ->when($record->exists, fn (Builder $q) => $q->whereKeyNot($record->getKey()))
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function uniqueRule(string $column, array $input, Model $record): mixed
    {
        $rule = Rule::unique($record->getTable(), $column)->ignore($record->getKey());

        return $this->uniqueWithin ? $rule->where($this->uniqueWithin, $input[$this->uniqueWithin] ?? null) : $rule;
    }

    /**
     * Readable names in validation messages: "title (FR)" rather than "title.fr".
     *
     * @param  list<Field>  $fields
     * @param  list<string>  $paths
     * @return array<string, string>
     */
    private function attributeNames(array $fields, array $paths): array
    {
        $locales = Field::locales();
        $names = [];

        foreach ($paths as $path) {
            $segments = explode('.', $path);
            $locale = in_array(end($segments), $locales, true) ? array_pop($segments) : null;
            $last = collect($segments)->reverse()->first(fn (string $segment) => ! ctype_digit($segment)) ?? $path;

            $top = collect($fields)->first(fn (Field $field) => $field->name === $segments[0]);
            $label = count($segments) === 1 && $top ? $top->labelText() : Field::ui("admin.fields.{$last}");

            $names[$path] = $locale ? $label.' ('.strtoupper($locale).')' : $label;
        }

        return $names;
    }

    // ----- Helpers for subclasses --------------------------------------------------------

    /**
     * A status filter for publishable models.
     *
     * @return array{label: string, options: array<string, string>, apply: Closure}
     */
    protected function statusFilter(): array
    {
        return [
            'label' => 'admin.fields.status',
            'options' => self::statusOptions(),
            'apply' => fn (Builder $q, string $value) => $q->where('status', $value),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected static function statusOptions(): array
    {
        return ['draft' => 'admin.status.draft', 'published' => 'admin.status.published', 'archived' => 'admin.status.archived'];
    }

    /**
     * Status and publication date fields shared by publishable models.
     *
     * @return list<Field>
     */
    protected static function publishing(): array
    {
        return [
            Field::select('status', self::statusOptions())->required()->default('draft')->half(),
            Field::datetime('published_at')->hint('admin.hints.published_at')->half(),
        ];
    }

    /** Translated label of the record, for lists and relation options. */
    protected static function label(Model $record): string
    {
        return Field::recordLabel($record);
    }
}
