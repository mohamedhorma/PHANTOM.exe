<?php

namespace App\Support;

/**
 * Resolves locale-keyed values ({"fr": "...", "en": "..."}) found in JSON
 * config, content blocks, stories and settings.
 */
final class Localized
{
    public static function text(mixed $value, ?string $locale = null): ?string
    {
        if (is_string($value) || $value === null) {
            return $value;
        }

        if (! is_array($value)) {
            return null;
        }

        foreach ([$locale ?? app()->getLocale(), config('app.fallback_locale'), '*'] as $candidate) {
            if (filled($value[$candidate] ?? null)) {
                return $value[$candidate];
            }
        }

        $first = collect($value)->first(fn ($v) => is_string($v) && filled($v));

        return is_string($first) ? $first : null;
    }

    /**
     * Walk any JSON structure and replace each locale-keyed object with its
     * text in the active language. Everything else is returned unchanged.
     */
    public static function resolve(mixed $value, ?string $locale = null): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (self::isLocaleMap($value)) {
            return self::text($value, $locale);
        }

        return array_map(fn ($item) => self::resolve($item, $locale), $value);
    }

    /** A non-empty object whose keys are all known locale codes and whose values are text. */
    private static function isLocaleMap(array $value): bool
    {
        if ($value === [] || array_is_list($value)) {
            return false;
        }

        $locales = [...array_keys(config('engine.locales')), '*'];

        foreach ($value as $key => $text) {
            if (! in_array($key, $locales, true) || ! (is_string($text) || $text === null)) {
                return false;
            }
        }

        return true;
    }
}
