<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Locale-keyed JSON ({"fr": "...", "ar": "..."}) stored with real UTF-8
 * characters instead of \u escapes, so database searches (LIKE) match
 * accented and Arabic text.
 *
 * @implements CastsAttributes<array<string, string|null>, array<string, string|null>>
 */
class TranslatableJson implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        if ($value === null) {
            return null;
        }

        $decoded = json_decode($value, true);

        // A plain string stored by mistake is treated as text in every language.
        return is_array($decoded) ? $decoded : ['*' => (string) $value];
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        return json_encode(is_array($value) ? $value : [config('app.locale') => (string) $value], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
