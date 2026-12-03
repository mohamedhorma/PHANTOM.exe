<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Field;
use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\Modes;
use App\Services\Settings;
use App\Services\Theme;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Identity, presentation modes, gamification and theme: the runtime
 * settings groups of config('engine.settings').
 */
class SettingsController extends Controller
{
    private const GROUPS = ['identity', 'modes', 'gamification', 'theme', 'offline'];

    public function __construct(private readonly Settings $settings) {}

    public function edit(): Response
    {
        $identity = $this->settings->get('identity');
        $logo = filled($identity['logo'] ?? null) ? Media::query()->where('disk', 'public')->where('path', $identity['logo'])->first() : null;

        return Inertia::render('admin/settings', [
            'settings' => [
                'identity' => [
                    'name' => $this->translatable()->present($identity['name'] ?? null),
                    'tagline' => $this->translatable()->present($identity['tagline'] ?? null),
                    'logo' => $logo?->id,
                ],
                'modes' => collect(Modes::ALL)->mapWithKeys(fn (string $mode) => [$mode => (bool) $this->settings->get("modes.{$mode}")])->all(),
                'gamification' => [
                    'enabled' => (bool) $this->settings->get('gamification.enabled'),
                    'leaderboard' => (bool) $this->settings->get('gamification.leaderboard'),
                    'level_thresholds' => array_values($this->settings->get('gamification.level_thresholds', [])),
                ],
                'offline' => [
                    'enabled' => (bool) $this->settings->get('offline.enabled'),
                    'missions' => (bool) $this->settings->get('offline.missions'),
                ],
                'theme' => [
                    'preset' => $this->settings->get('theme.preset'),
                    'font' => $this->settings->get('theme.font'),
                    'radius' => $this->settings->get('theme.radius'),
                    'colors' => [
                        'light' => (object) $this->settings->get('theme.colors.light', []),
                        'dark' => (object) $this->settings->get('theme.colors.dark', []),
                    ],
                ],
            ],
            'logo' => $logo ? MediaController::item($logo) : null,
            'options' => [
                'presets' => array_keys(config('engine.theme_presets')),
                'fonts' => array_keys(config('engine.fonts')),
                'tokens' => config('engine.theme_tokens'),
            ],
            'locales' => collect(config('engine.locales'))
                ->map(fn (array $meta, string $code) => ['code' => $code, 'name' => $meta['name'], 'dir' => $meta['dir']])
                ->values(),
        ]);
    }

    public function update(Request $request, string $group): RedirectResponse
    {
        abort_unless(in_array($group, self::GROUPS, true), 404);

        $this->settings->replace($group, match ($group) {
            'identity' => $this->identity($request),
            'modes' => $this->modes($request),
            'gamification' => $this->gamification($request),
            'theme' => $this->theme($request),
            'offline' => $this->offline($request),
        });

        return back()->with('success', __('ui.admin.settings.saved'));
    }

    public function reset(string $group): RedirectResponse
    {
        abort_unless(in_array($group, self::GROUPS, true), 404);

        $this->settings->reset($group);

        return back()->with('success', __('ui.admin.settings.restored'));
    }

    /**
     * @return array<string, mixed>
     */
    private function identity(Request $request): array
    {
        $name = $this->translatable()->required()->label('admin.settings.name');
        $tagline = $this->translatable()->label('admin.settings.tagline');

        $request->validate([
            ...$name->validation('name', $request->input('name')),
            ...$tagline->validation('tagline', $request->input('tagline')),
            'logo' => ['nullable', 'integer', Rule::exists('media', 'id')->where('disk', 'public')->whereIn('type', ['image', 'svg'])],
        ], [], ['name' => $name->labelText()]);

        return [
            'name' => $name->normalize($request->input('name')),
            'tagline' => $tagline->normalize($request->input('tagline')),
            'logo' => $request->filled('logo') ? Media::query()->whereKey($request->integer('logo'))->value('path') : null,
        ];
    }

    /**
     * @return array<string, bool>
     */
    private function modes(Request $request): array
    {
        $rules = collect(Modes::ALL)->mapWithKeys(fn (string $mode) => [$mode => ['required', 'boolean']])->all();
        $request->validate($rules);

        $modes = collect(Modes::ALL)->mapWithKeys(fn (string $mode) => [$mode => $request->boolean($mode)])->all();
        if (! in_array(true, $modes, true)) {
            throw ValidationException::withMessages(['modes' => __('ui.admin.settings.oneMode')]);
        }

        return $modes;
    }

    /**
     * @return array<string, mixed>
     */
    private function gamification(Request $request): array
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'leaderboard' => ['required', 'boolean'],
            'level_thresholds' => ['required', 'array', 'min:1', 'max:50', $this->increasing()],
            'level_thresholds.*' => ['required', 'integer', 'min:1', 'max:100000000'],
        ]);

        return [
            'enabled' => $request->boolean('enabled'),
            'leaderboard' => $request->boolean('leaderboard'),
            'level_thresholds' => array_map('intval', array_values($data['level_thresholds'])),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function theme(Request $request): array
    {
        $tokens = config('engine.theme_tokens');

        $data = $request->validate([
            'preset' => ['required', Rule::in(array_keys(config('engine.theme_presets')))],
            'font' => ['required', Rule::in(array_keys(config('engine.fonts')))],
            'radius' => ['required', 'string', fn (string $attribute, mixed $value, Closure $fail) => Theme::isLength($value) ? null : $fail(__('ui.admin.settings.invalidRadius'))],
            'colors' => ['nullable', 'array:light,dark'],
            'colors.*' => ['nullable', 'array'],
            'colors.*.*' => ['nullable', 'string', 'max:64', fn (string $attribute, mixed $value, Closure $fail) => $value === null || Theme::isColor($value) ? null : $fail(__('ui.admin.settings.invalidColor'))],
        ]);

        $colors = [];
        foreach (['light', 'dark'] as $scheme) {
            $colors[$scheme] = collect($data['colors'][$scheme] ?? [])
                ->filter(fn ($value, $token) => in_array($token, $tokens, true) && filled($value))
                ->map(fn (string $value) => trim($value))
                ->all();
        }

        return ['preset' => $data['preset'], 'font' => $data['font'], 'radius' => $data['radius'], 'colors' => $colors];
    }

    /**
     * @return array<string, bool>
     */
    private function offline(Request $request): array
    {
        $request->validate(['enabled' => ['required', 'boolean'], 'missions' => ['required', 'boolean']]);

        return ['enabled' => $request->boolean('enabled'), 'missions' => $request->boolean('missions')];
    }

    private function increasing(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $values = array_values((array) $value);
            foreach ($values as $i => $threshold) {
                if ($i > 0 && (int) $threshold <= (int) $values[$i - 1]) {
                    $fail(__('ui.admin.settings.thresholdsOrder'));

                    return;
                }
            }
        };
    }

    private function translatable(): Field
    {
        return Field::text('value')->translatable();
    }
}
