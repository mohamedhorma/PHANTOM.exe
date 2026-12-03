<?php

namespace App\Services;

use App\Models\UiTranslation;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

/**
 * Interface strings: lang/{locale}/ui.php with admin overrides from the
 * database applied on top, cached per locale.
 */
class UiTranslations
{
    /**
     * @return array<string, mixed>
     */
    public function for(string $locale): array
    {
        return Cache::rememberForever($this->cacheKey($locale), function () use ($locale) {
            $strings = trans('ui', [], $locale);
            $strings = is_array($strings) ? $strings : [];

            UiTranslation::query()
                ->where('locale', $locale)
                ->pluck('value', 'key')
                ->each(function (string $value, string $key) use (&$strings) {
                    Arr::set($strings, $key, $value);
                });

            return $strings;
        });
    }

    public function override(string $locale, string $key, string $value): void
    {
        UiTranslation::query()->updateOrCreate(['locale' => $locale, 'key' => $key], ['value' => $value]);
        $this->flush($locale);
    }

    /** Go back to the lang file's value. */
    public function restore(string $locale, string $key): void
    {
        UiTranslation::query()->where('locale', $locale)->where('key', $key)->delete();
        $this->flush($locale);
    }

    /**
     * The lang file's strings as flat dot keys (no overrides).
     *
     * @return array<string, string>
     */
    public function defaults(string $locale): array
    {
        $strings = trans('ui', [], $locale);

        return is_array($strings) ? array_filter(Arr::dot($strings), 'is_string') : [];
    }

    public function flush(?string $locale = null): void
    {
        foreach ($locale ? [$locale] : array_keys(config('engine.locales')) as $code) {
            Cache::forget($this->cacheKey($code));
        }
    }

    /** Includes the lang file's mtime so editing ui.php invalidates the cache. */
    private function cacheKey(string $locale): string
    {
        $file = lang_path("{$locale}/ui.php");

        return "engine.ui_translations.{$locale}.".(is_file($file) ? filemtime($file) : 0);
    }
}
