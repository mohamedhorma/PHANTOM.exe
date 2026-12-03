<?php

namespace App\Admin;

use App\Services\UiTranslations;
use App\Support\Localized;
use Closure;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * One editable value of an admin resource: how the form shows it, how it is
 * validated and how the submitted value is stored.
 *
 * Fields nest (repeater, group, variant), so structured JSON such as quiz
 * questions, story choices or content blocks gets a real form, while the
 * `json` type stays available for data with no fixed shape.
 */
final class Field
{
    public bool $required = false;

    public bool $translatable = false;

    public bool $half = false;

    public ?string $hint = null;

    public ?string $label = null;

    public ?float $min = null;

    public ?float $max = null;

    public ?float $step = null;

    public int $maxLength = 255;

    public mixed $default = null;

    /** Slug fields: the translatable field the slug is generated from. */
    public ?string $from = null;

    /** Media fields: accepted media types. @var list<string> */
    public array $mediaTypes = [];

    /** Variant fields: the sibling whose value picks the sub-fields. */
    public ?string $on = null;

    /** @var list<Field> */
    public array $fields = [];

    /** @var array<string, list<Field>> */
    public array $variants = [];

    /** @var list<mixed> */
    private array $extraRules = [];

    /** @var list<array{value: string, label: string}>|Closure|null */
    private array|Closure|null $options = null;

    /** Relation fields: the related model class. @var class-string<Model>|null */
    public ?string $model = null;

    private function __construct(public readonly string $name, public readonly string $type) {}

    // ----- Types -------------------------------------------------------------------------

    public static function text(string $name): self
    {
        return new self($name, 'text');
    }

    /** An icon name from the frontend's icon list (components/named-icon.tsx). */
    public static function icon(string $name): self
    {
        return tap(new self($name, 'icon'), fn (self $f) => $f->maxLength = 64);
    }

    public static function textarea(string $name): self
    {
        return tap(new self($name, 'textarea'), fn (self $f) => $f->maxLength = 20000);
    }

    /** HTML, sanitized when displayed (see HtmlSanitizer). */
    public static function html(string $name): self
    {
        return tap(new self($name, 'html'), fn (self $f) => $f->maxLength = 100000);
    }

    /** Left empty, it is generated from `$from` when the record is saved. */
    public static function slug(string $name = 'slug', string $from = 'title'): self
    {
        return tap(new self($name, 'slug'), fn (self $f) => $f->from = $from);
    }

    public static function number(string $name): self
    {
        return new self($name, 'number');
    }

    public static function checkbox(string $name): self
    {
        return tap(new self($name, 'checkbox'), fn (self $f) => $f->default = false);
    }

    public static function datetime(string $name): self
    {
        return new self($name, 'datetime');
    }

    public static function color(string $name): self
    {
        return tap(new self($name, 'color'), fn (self $f) => $f->extraRules = ['regex:/^#[0-9a-fA-F]{6}$/']);
    }

    /**
     * @param  list<string>  $types  accepted media types
     */
    public static function media(string $name, array $types = ['image']): self
    {
        return tap(new self($name, 'media'), fn (self $f) => $f->mediaTypes = $types);
    }

    /**
     * @param  array<string, string>|list<string>|Closure  $options  value => label key, a list of values, or a closure returning [{value, label}]
     */
    public static function select(string $name, array|Closure $options): self
    {
        return tap(new self($name, 'select'), fn (self $f) => $f->options = $options);
    }

    /**
     * @param  array<string, string>|list<string>|Closure  $options
     */
    public static function multiselect(string $name, array|Closure $options): self
    {
        return tap(new self($name, 'multiselect'), fn (self $f) => $f->options = $options);
    }

    /**
     * A belongs-to select (or a belongs-to-many list with $many) over another model.
     *
     * @param  class-string<Model>  $model
     * @param  (Closure(Model): string)|null  $label
     */
    public static function relation(string $name, string $model, ?Closure $label = null, bool $many = false, ?Closure $query = null): self
    {
        $field = new self($name, $many ? 'multiselect' : 'select');
        $field->model = $model;
        $field->options = fn () => ($query ? $query($model::query()) : $model::query())->get()
            ->map(fn (Model $record) => ['value' => (string) $record->getKey(), 'label' => $label ? $label($record) : self::recordLabel($record)])
            ->values()
            ->all();

        return $field;
    }

    /** A list of short strings (accepted answers, correct options...). */
    public static function list(string $name): self
    {
        return new self($name, 'list');
    }

    /** Free JSON, for data with no fixed shape. */
    public static function json(string $name): self
    {
        return new self($name, 'json');
    }

    /**
     * @param  list<Field>  $fields
     */
    public static function repeater(string $name, array $fields): self
    {
        return tap(new self($name, 'repeater'), fn (self $f) => $f->fields = $fields);
    }

    /**
     * @param  list<Field>  $fields
     */
    public static function group(string $name, array $fields): self
    {
        return tap(new self($name, 'group'), fn (self $f) => $f->fields = $fields);
    }

    /**
     * An object whose fields depend on a sibling value (mission config by
     * mission type, block data by block type). Values without a schema are
     * edited as JSON. Keys the schema does not know are kept on save.
     *
     * @param  array<string, list<Field>>  $variants
     */
    public static function variant(string $name, string $on, array $variants): self
    {
        $field = new self($name, 'variant');
        $field->on = $on;
        $field->variants = $variants;

        return $field;
    }

    // ----- Modifiers ---------------------------------------------------------------------

    public function required(bool $required = true): self
    {
        $this->required = $required;

        return $this;
    }

    public function translatable(): self
    {
        $this->translatable = true;

        return $this;
    }

    public function half(): self
    {
        $this->half = true;

        return $this;
    }

    public function label(string $key): self
    {
        $this->label = $key;

        return $this;
    }

    public function hint(string $key): self
    {
        $this->hint = $key;

        return $this;
    }

    public function between(?float $min, ?float $max, ?float $step = null): self
    {
        [$this->min, $this->max, $this->step] = [$min, $max, $step];

        return $this;
    }

    public function default(mixed $value): self
    {
        $this->default = $value;

        return $this;
    }

    /**
     * @param  list<mixed>  $rules
     */
    public function rules(array $rules): self
    {
        $this->extraRules = [...$this->extraRules, ...$rules];

        return $this;
    }

    // ----- Validation --------------------------------------------------------------------

    /**
     * Rules for this field at $path. Built from the submitted value, so
     * repeater rows and variants are validated against their own fields.
     *
     * @param  array<string, mixed>  $siblings
     * @return array<string, list<mixed>>
     */
    public function validation(string $path, mixed $value, array $siblings = []): array
    {
        $presence = $this->required ? 'required' : 'nullable';

        if ($this->translatable) {
            $rules = [$path => [$presence, 'array:'.implode(',', self::locales())]];
            if ($this->required) {
                $rules[$path][] = function (string $attribute, mixed $value, Closure $fail) {
                    if (collect((array) $value)->filter(fn ($text) => is_string($text) && trim($text) !== '')->isEmpty()) {
                        $fail(__('validation.required', ['attribute' => $this->labelText()]));
                    }
                };
            }
            foreach (self::locales() as $locale) {
                $rules["{$path}.{$locale}"] = ['nullable', 'string', "max:{$this->maxLength}", ...$this->extraRules];
            }

            return $rules;
        }

        $rules = match ($this->type) {
            'text', 'icon', 'textarea', 'html', 'color' => [$path => [$presence, 'string', "max:{$this->maxLength}"]],
            'slug' => [$path => ['required', 'string', 'max:191', 'alpha_dash:ascii']],
            'number' => [$path => array_values(array_filter([
                $presence, 'numeric',
                $this->min !== null ? "min:{$this->min}" : null,
                $this->max !== null ? "max:{$this->max}" : null,
            ]))],
            'checkbox' => [$path => ['boolean']],
            'datetime' => [$path => [$presence, 'date']],
            'media' => [$path => [$presence, 'integer', Rule::exists('media', 'id')->where('disk', 'public')->whereIn('type', $this->mediaTypes)]],
            'select' => [$path => [$presence, $this->model ? Rule::exists((new $this->model)->getTable(), 'id') : Rule::in($this->optionValues())]],
            'multiselect' => [
                $path => ['nullable', 'array'],
                "{$path}.*" => [$this->model ? Rule::exists((new $this->model)->getTable(), 'id') : Rule::in($this->optionValues())],
            ],
            'list' => [$path => [$presence, 'array', 'max:100'], "{$path}.*" => ['nullable', 'string', 'max:500']],
            'json' => [$path => [$presence, 'array']],
            'repeater' => $this->rowRules($path, $value, $presence),
            'group' => $this->nestedRules($path, $this->fields, $value, $presence),
            'variant' => $this->nestedRules($path, $this->variantFields($siblings), $value, $presence),
        };

        $rules[$path] = [...$rules[$path], ...$this->extraRules];

        return $rules;
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rowRules(string $path, mixed $value, string $presence): array
    {
        $rules = [$path => [$presence, 'array', 'max:200']];

        foreach (is_array($value) ? $value : [] as $index => $row) {
            $rules["{$path}.{$index}"] = ['array'];
            foreach ($this->fields as $field) {
                $rules += $field->validation("{$path}.{$index}.{$field->name}", is_array($row) ? ($row[$field->name] ?? null) : null, is_array($row) ? $row : []);
            }
        }

        return $rules;
    }

    /**
     * @param  list<Field>|null  $fields  null: free JSON
     * @return array<string, list<mixed>>
     */
    private function nestedRules(string $path, ?array $fields, mixed $value, string $presence): array
    {
        $rules = [$path => [$presence, 'array']];
        $value = is_array($value) ? $value : [];

        foreach ($fields ?? [] as $field) {
            $rules += $field->validation("{$path}.{$field->name}", $value[$field->name] ?? null, $value);
        }

        return $rules;
    }

    // ----- Storage -----------------------------------------------------------------------

    /**
     * The value to store, from the submitted (already validated) value.
     *
     * @param  array<string, mixed>  $siblings
     */
    public function normalize(mixed $value, array $siblings = []): mixed
    {
        if ($this->translatable) {
            $texts = collect(is_array($value) ? $value : [])
                ->only(self::locales())
                ->map(fn ($text) => is_string($text) ? trim($text) : null)
                ->filter(fn ($text) => $text !== null && $text !== '');

            return $texts->isEmpty() ? null : $texts->all();
        }

        // Empty values fall back to the default (e.g. sort 0), so NOT NULL columns stay valid.
        return match ($this->type) {
            'text', 'icon', 'textarea', 'html', 'color', 'slug' => is_string($value) && trim($value) !== '' ? trim($value) : null,
            'number' => is_numeric($value) ? $value + 0 : null,
            'checkbox' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'datetime' => filled($value) ? Carbon::parse($value) : null,
            'media' => filled($value) ? (int) $value : null,
            'select' => filled($value) ? ($this->model ? (int) $value : (string) $value) : null,
            'multiselect' => collect(is_array($value) ? $value : [])
                ->filter(fn ($v) => filled($v))
                ->map(fn ($v) => $this->model ? (int) $v : (string) $v)
                ->unique()->values()->all(),
            'list' => collect(is_array($value) ? $value : [])
                ->map(fn ($v) => is_scalar($v) ? trim((string) $v) : '')
                ->filter(fn (string $v) => $v !== '')
                ->values()->all(),
            'json' => is_array($value) ? $value : null,
            'repeater' => collect(is_array($value) ? $value : [])
                ->map(fn ($row) => $this->normalizeObject($this->fields, is_array($row) ? $row : []))
                ->values()->all(),
            'group' => $this->normalizeObject($this->fields, is_array($value) ? $value : []) ?: null,
            'variant' => ($fields = $this->variantFields($siblings)) === null
                ? (is_array($value) && $value !== [] ? $value : null)
                : ($this->normalizeObject($fields, is_array($value) ? $value : []) ?: null),
        } ?? $this->default;
    }

    /**
     * Known keys are normalized, unknown keys kept as they are (a custom
     * mission may store settings the form does not know about).
     *
     * @param  list<Field>  $fields
     * @param  array<string, mixed>  $value
     * @return array<string, mixed>
     */
    private function normalizeObject(array $fields, array $value): array
    {
        $known = [];
        foreach ($fields as $field) {
            $known[$field->name] = $field->normalize($value[$field->name] ?? null, $value);
        }

        $other = array_diff_key($value, $known);

        return array_filter([...$other, ...$known], fn ($v) => $v !== null && $v !== []);
    }

    /**
     * The stored value as the form edits it.
     *
     * @param  array<string, mixed>  $siblings
     */
    public function present(mixed $stored, array $siblings = []): mixed
    {
        if ($this->translatable) {
            $stored = is_string($stored) ? [config('app.fallback_locale') => $stored] : (array) $stored;

            return collect(self::locales())->mapWithKeys(fn (string $locale) => [$locale => (string) ($stored[$locale] ?? '')])->all();
        }

        $stored ??= $this->default;

        return match ($this->type) {
            'text', 'icon', 'textarea', 'html', 'color', 'slug', 'number' => $stored === null ? '' : (string) $stored,
            'checkbox' => (bool) $stored,
            'datetime' => $stored ? Carbon::parse($stored instanceof DateTimeInterface ? $stored : (string) $stored)->format('Y-m-d\TH:i') : '',
            'media' => $stored === null ? null : (int) $stored,
            'select' => $stored === null ? '' : (string) ($stored instanceof \BackedEnum ? $stored->value : $stored),
            'multiselect', 'list' => collect((array) $stored)->map(fn ($v) => (string) $v)->values()->all(),
            'json' => $stored,
            'repeater' => collect(is_array($stored) ? $stored : [])
                ->map(fn ($row) => $this->presentObject($this->fields, is_array($row) ? $row : []))
                ->values()->all(),
            'group' => $this->presentObject($this->fields, is_array($stored) ? $stored : []),
            'variant' => ($fields = $this->variantFields($siblings)) === null
                ? (is_array($stored) ? $stored : null)
                : $this->presentObject($fields, is_array($stored) ? $stored : []),
        };
    }

    /**
     * @param  list<Field>  $fields
     * @param  array<string, mixed>  $stored
     * @return array<string, mixed>
     */
    private function presentObject(array $fields, array $stored): array
    {
        $values = $stored;
        foreach ($fields as $field) {
            $values[$field->name] = $field->present($stored[$field->name] ?? null, $stored);
        }

        return $values;
    }

    // ----- Schema for the form -----------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'name' => $this->name,
            'type' => $this->type,
            'label' => self::ui($this->label ?? "admin.fields.{$this->name}"),
            'hint' => $this->hint ? self::ui($this->hint) : null,
            'required' => $this->required,
            'translatable' => $this->translatable,
            'half' => $this->half,
            'min' => $this->min,
            'max' => $this->max,
            'step' => $this->step,
            'on' => $this->on,
            'mediaTypes' => $this->mediaTypes ?: null,
            'options' => in_array($this->type, ['select', 'multiselect'], true) ? $this->resolvedOptions() : null,
            'fields' => $this->fields ? array_map(fn (self $f) => $f->toArray(), $this->fields) : null,
            'variants' => $this->variants
                ? collect($this->variants)->map(fn (array $fields) => array_map(fn (self $f) => $f->toArray(), $fields))->all()
                : null,
        ], fn ($v) => $v !== null && $v !== false);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function resolvedOptions(): array
    {
        if ($this->options instanceof Closure) {
            return ($this->options)();
        }

        $options = $this->options ?? [];

        return array_is_list($options)
            ? array_map(fn ($value) => ['value' => (string) $value, 'label' => (string) $value], $options)
            : collect($options)->map(fn (string $label, string $value) => ['value' => (string) $value, 'label' => self::ui($label)])->values()->all();
    }

    /**
     * @return list<string>
     */
    private function optionValues(): array
    {
        return array_column($this->resolvedOptions(), 'value');
    }

    /**
     * @param  array<string, mixed>  $siblings
     * @return list<Field>|null
     */
    private function variantFields(array $siblings): ?array
    {
        $key = $siblings[$this->on] ?? null;
        $key = $key instanceof \BackedEnum ? $key->value : $key;

        return is_string($key) ? ($this->variants[$key] ?? null) : null;
    }

    public function labelText(): string
    {
        return self::ui($this->label ?? "admin.fields.{$this->name}");
    }

    // ----- Helpers -----------------------------------------------------------------------

    /**
     * @return list<string>
     */
    public static function locales(): array
    {
        return array_keys(config('engine.locales'));
    }

    /** An interface string in the current language, admin overrides included. */
    public static function ui(string $key): string
    {
        $value = data_get(app(UiTranslations::class)->for(app()->getLocale()), $key);

        return is_string($value) ? $value : $key;
    }

    public static function recordLabel(Model $record): string
    {
        foreach (['title', 'name'] as $attribute) {
            $text = Localized::text($record->getAttribute($attribute));
            if (filled($text)) {
                return $text;
            }
        }

        return (string) ($record->getAttribute('slug') ?? $record->getKey());
    }
}
