<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UiTranslation;
use App\Services\UiTranslations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Interface strings: each key of lang/{locale}/ui.php with its value in
 * every language. Edits are stored as overrides; clearing one (or typing
 * the file's value back) restores the file's text.
 */
class TranslationController extends Controller
{
    private const PER_PAGE = 25;

    public function __construct(private readonly UiTranslations $translations) {}

    public function index(Request $request): Response
    {
        $query = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'group' => ['nullable', 'string', 'max:64'],
            'missing' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $locales = array_keys(config('engine.locales'));
        $defaults = collect($locales)->mapWithKeys(fn (string $locale) => [$locale => $this->translations->defaults($locale)]);
        $overrides = UiTranslation::query()->get()->groupBy('locale')->map(fn ($rows) => $rows->pluck('value', 'key'));

        $rows = collect($defaults->flatMap(fn (array $strings) => array_keys($strings))->unique()->sort()->values())
            ->map(fn (string $key) => [
                'key' => $key,
                'values' => collect($locales)->mapWithKeys(fn (string $locale) => [$locale => [
                    'default' => $defaults[$locale][$key] ?? null,
                    'override' => $overrides[$locale][$key] ?? null,
                ]])->all(),
            ]);

        $groups = $rows->map(fn (array $row) => strtok($row['key'], '.'))->unique()->values();

        $search = mb_strtolower($query['search'] ?? '');
        $filtered = $rows
            ->when($query['group'] ?? null, fn ($rows, string $group) => $rows->filter(fn (array $row) => str_starts_with($row['key'], "{$group}.")))
            ->when($request->boolean('missing'), fn ($rows) => $rows->filter(
                fn (array $row) => collect($row['values'])->contains(fn (array $value) => blank($value['override'] ?? $value['default']))
            ))
            ->when($search !== '', fn ($rows) => $rows->filter(
                fn (array $row) => str_contains(mb_strtolower($row['key']), $search)
                    || collect($row['values'])->contains(fn (array $value) => str_contains(mb_strtolower((string) ($value['override'] ?? $value['default'])), $search))
            ))
            ->values();

        $page = (int) ($query['page'] ?? 1);
        $paginator = new LengthAwarePaginator($filtered->forPage($page, self::PER_PAGE)->values(), $filtered->count(), self::PER_PAGE, $page, [
            'path' => $request->url(),
            'query' => $request->except('page'),
        ]);

        return Inertia::render('admin/translations', [
            'rows' => $paginator,
            'groups' => $groups,
            'query' => ['search' => $query['search'] ?? '', 'group' => $query['group'] ?? null, 'missing' => $request->boolean('missing')],
            'locales' => collect(config('engine.locales'))
                ->map(fn (array $meta, string $code) => ['code' => $code, 'name' => $meta['name'], 'dir' => $meta['dir']])
                ->values(),
            'overrides' => UiTranslation::query()->count(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $locales = array_keys(config('engine.locales'));
        $known = collect($locales)->flatMap(fn (string $locale) => array_keys($this->translations->defaults($locale)))->unique();

        $data = $request->validate([
            'key' => ['required', 'string', Rule::in($known->all())],
            'values' => ['required', 'array:'.implode(',', $locales)],
            'values.*' => ['nullable', 'string', 'max:2000'],
        ]);

        foreach ($locales as $locale) {
            $value = $data['values'][$locale] ?? null;
            $default = $this->translations->defaults($locale)[$data['key']] ?? null;

            if (blank($value) || $value === $default) {
                $this->translations->restore($locale, $data['key']);
            } else {
                $this->translations->override($locale, $data['key'], $value);
            }
        }

        return back()->with('success', __('ui.admin.translations.saved'));
    }
}
