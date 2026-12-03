<?php

namespace App\Models\Concerns;

use App\Casts\TranslatableJson;
use App\Support\Localized;

/**
 * Translatable attributes stored as JSON objects keyed by locale:
 * {"fr": "...", "en": "...", "ar": "..."}.
 *
 * Declare them in `protected array $translatable = [...]` on the model.
 */
trait HasTranslations
{
    public function initializeHasTranslations(): void
    {
        $this->mergeCasts(array_fill_keys($this->translatable, TranslatableJson::class));
    }

    /**
     * The value in the requested (or current) locale, falling back to the
     * app fallback locale, then to the first non-empty value.
     */
    public function translate(string $attribute, ?string $locale = null): ?string
    {
        return Localized::text($this->getAttribute($attribute), $locale);
    }

    /**
     * Every translatable attribute resolved to a single string.
     *
     * @return array<string, string|null>
     */
    public function translated(?string $locale = null): array
    {
        return collect($this->translatable)
            ->mapWithKeys(fn (string $attribute) => [$attribute => $this->translate($attribute, $locale)])
            ->all();
    }
}
