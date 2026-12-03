<?php

namespace App\Http\Controllers\Admin;

use App\Admin\AdminResources;
use App\Admin\Field;
use App\Admin\Resource;
use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * List, create, edit and delete any registered admin resource. What each
 * resource looks like is described by its App\Admin\Resources class.
 */
class ResourceController extends Controller
{
    private const PER_PAGE = [10, 25, 50];

    public function __construct(private readonly AdminResources $resources) {}

    public function index(Request $request, string $resource): Response
    {
        $admin = $this->resource($resource);

        $query = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in($admin->sortableColumns())],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', Rule::in(self::PER_PAGE)],
            'filter' => ['nullable', 'array'],
            'filter.*' => ['nullable', 'string', 'max:100'],
        ]);

        $sortable = $admin->sortableColumns();
        $filters = $admin->filters();

        $rows = $admin->listQuery($query)
            ->paginate($query['per_page'] ?? self::PER_PAGE[0])
            ->withQueryString()
            ->through(fn (Model $record) => [
                'id' => $record->getKey(),
                ...$admin->row($record),
                '_links' => $admin->links($record),
                '_url' => $admin->publicUrl($record),
            ]);

        return Inertia::render('admin/resources/index', [
            'resource' => AdminResources::meta($admin),
            'columns' => collect($admin->columns())
                ->map(fn (string $type, string $key) => ['key' => $key, 'type' => $type, 'label' => Field::ui("admin.fields.{$key}"), 'sortable' => in_array($key, $sortable, true)])
                ->values(),
            'filters' => collect($filters)
                ->map(fn (array $filter, string $key) => [
                    'key' => $key,
                    'label' => Field::ui($filter['label']),
                    'field' => $filter['field'] ?? null,
                    'options' => collect($filter['options'])->map(fn (string $label, $value) => ['value' => (string) $value, 'label' => Field::ui($label)])->values(),
                ])
                ->values(),
            'rows' => $rows,
            'query' => [
                'search' => $query['search'] ?? '',
                'sort' => $query['sort'] ?? null,
                'direction' => $query['direction'] ?? null,
                'per_page' => (int) ($query['per_page'] ?? self::PER_PAGE[0]),
                'filter' => (object) array_filter($query['filter'] ?? [], fn ($value, $key) => filled($value) && isset($filters[$key]), ARRAY_FILTER_USE_BOTH),
            ],
            'perPageOptions' => self::PER_PAGE,
        ]);
    }

    public function create(Request $request, string $resource): Response
    {
        $admin = $this->resource($resource);
        $values = $admin->values(null);

        // Opened from a filtered list (e.g. a story's scenes): preselect the parent.
        foreach ((array) $request->query('preset', []) as $name => $value) {
            if (array_key_exists($name, $values) && is_string($value)) {
                $values[$name] = $value;
            }
        }

        return $this->form($admin, null, $values);
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        $admin = $this->resource($resource);
        $class = $admin->model();
        $record = $admin->save(new $class, $request->all());

        return to_route('admin.resources.edit', [$resource, $record->getKey()])
            ->with('success', __('ui.admin.saved', ['name' => Field::recordLabel($record)]));
    }

    public function edit(string $resource, string $id): Response
    {
        $admin = $this->resource($resource);
        $record = $admin->model()::query()->findOrFail($id);

        return $this->form($admin, $record, $admin->values($record));
    }

    public function update(Request $request, string $resource, string $id): RedirectResponse
    {
        $admin = $this->resource($resource);
        $record = $admin->save($admin->model()::query()->findOrFail($id), $request->all());

        return back()->with('success', __('ui.admin.saved', ['name' => Field::recordLabel($record)]));
    }

    public function destroy(string $resource, string $id): RedirectResponse
    {
        $admin = $this->resource($resource);
        $record = $admin->model()::query()->findOrFail($id);
        $record->delete();

        return to_route('admin.resources.index', $resource)
            ->with('success', __('ui.admin.deleted', ['name' => Field::recordLabel($record)]));
    }

    /**
     * Media ids used anywhere in the form values.
     *
     * @param  list<Field>  $fields
     * @param  array<string, mixed>  $values
     * @return list<int>
     */
    private function mediaIn(array $fields, array $values): array
    {
        $ids = [];

        foreach ($fields as $field) {
            $value = $values[$field->name] ?? null;

            if ($field->type === 'media' && is_int($value)) {
                $ids[] = $value;
            } elseif ($field->type === 'repeater') {
                foreach (is_array($value) ? $value : [] as $row) {
                    $ids = [...$ids, ...$this->mediaIn($field->fields, is_array($row) ? $row : [])];
                }
            } elseif (in_array($field->type, ['group', 'variant'], true) && is_array($value)) {
                foreach ([$field->fields, ...array_values($field->variants)] as $nested) {
                    $ids = [...$ids, ...$this->mediaIn($nested, $value)];
                }
            }
        }

        return array_values(array_unique($ids));
    }

    private function resource(string $key): Resource
    {
        $resource = $this->resources->find($key);
        Gate::authorize($resource->ability());

        return $resource;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function form(Resource $admin, ?Model $record, array $values): Response
    {
        $fields = $admin->formFields($record);
        $mediaIds = $this->mediaIn($fields, $values);

        return Inertia::render('admin/resources/form', [
            'resource' => AdminResources::meta($admin),
            'fields' => array_map(fn (Field $field) => $field->toArray(), $fields),
            'values' => (object) $values,
            // Previews for the media already chosen in the form.
            'media' => $mediaIds === [] ? (object) [] : Media::query()->whereIn('id', $mediaIds)->get()->mapWithKeys(fn (Media $media) => [$media->id => MediaController::item($media)]),
            'record' => $record ? [
                'id' => $record->getKey(),
                'label' => Field::recordLabel($record),
                'url' => $admin->publicUrl($record),
                'updated_at' => $record->updated_at?->toIso8601String(),
            ] : null,
            'locales' => collect(config('engine.locales'))
                ->map(fn (array $meta, string $code) => ['code' => $code, 'name' => $meta['name'], 'dir' => $meta['dir']])
                ->values(),
        ]);
    }
}
