<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

/**
 * Runtime settings: config('engine.settings') defaults with database
 * overrides merged on top. Read on every request, so the overrides are
 * cached until a group is saved; defaults always come from the current config.
 */
class Settings
{
    private const CACHE_KEY = 'engine.settings.overrides';

    /** @var array<string, mixed>|null */
    private ?array $resolved = null;

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->resolved !== null) {
            return $this->resolved;
        }

        $overrides = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()->pluck('value', 'key')->all());

        return $this->resolved = collect(config('engine.settings'))
            ->map(fn (array $defaults, string $group) => $this->merge($defaults, $overrides[$group] ?? []))
            ->all();
    }

    /** A value by dot path, e.g. get('modes.story'). */
    public function get(string $key, mixed $default = null): mixed
    {
        return data_get($this->all(), $key, $default);
    }

    /**
     * Save overrides for one group (merged over what is already stored).
     *
     * @param  array<string, mixed>  $values
     */
    public function put(string $group, array $values): void
    {
        if (! array_key_exists($group, config('engine.settings'))) {
            throw new InvalidArgumentException("Unknown settings group [{$group}].");
        }

        $current = Setting::query()->where('key', $group)->value('value') ?? [];
        $current = is_string($current) ? json_decode($current, true) : $current;

        Setting::query()->updateOrCreate(['key' => $group], ['value' => $this->merge($current, $values)]);

        $this->flush();
    }

    /**
     * Store a whole group as given (the admin form sends every value, so
     * removed entries such as a colour override really disappear).
     *
     * @param  array<string, mixed>  $values
     */
    public function replace(string $group, array $values): void
    {
        $this->reset($group);
        $this->put($group, $values);
    }

    /** Remove the overrides of one group, going back to the config defaults. */
    public function reset(string $group): void
    {
        Setting::query()->where('key', $group)->delete();

        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->resolved = null;
    }

    /**
     * Recursive merge where lists (e.g. level thresholds) are replaced, not combined.
     *
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function merge(array $base, array $overrides): array
    {
        foreach ($overrides as $key => $value) {
            $base[$key] = is_array($value) && ! array_is_list($value) && is_array($base[$key] ?? null) && ! array_is_list($base[$key])
                ? $this->merge($base[$key], $value)
                : $value;
        }

        return $base;
    }
}
