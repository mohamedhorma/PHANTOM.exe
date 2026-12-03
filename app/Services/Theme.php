<?php

namespace App\Services;

use App\Support\Contrast;
use Illuminate\Support\Facades\Storage;

/**
 * Resolves the active theme (preset + overrides) into safe CSS variables,
 * font links and identity for the page shell.
 */
class Theme
{
    /**
     * Colours accepted from settings: hex, rgb(a), hsl(a) or oklch. Anything
     * else is dropped, so a stored value can never break out of the <style> tag.
     */
    private const COLOR = '/^(#[0-9a-fA-F]{3,8}|(rgb|rgba|hsl|hsla|oklch)\(\s*[0-9.,%\s\/-]+\))$/';

    private const LENGTH = '/^\d+(\.\d+)?(rem|px|em)$/';

    public function __construct(private readonly Settings $settings) {}

    public static function isColor(mixed $value): bool
    {
        return is_string($value) && preg_match(self::COLOR, trim($value)) === 1;
    }

    public static function isLength(mixed $value): bool
    {
        return is_string($value) && preg_match(self::LENGTH, $value) === 1;
    }

    /**
     * @return array{light: array<string, string>, dark: array<string, string>}
     */
    public function colors(): array
    {
        $theme = $this->settings->get('theme');
        $preset = config('engine.theme_presets.'.($theme['preset'] ?? 'default'), ['light' => [], 'dark' => []]);

        return collect(['light', 'dark'])
            // Overrides are sanitized on their own, so an invalid value is
            // dropped and the preset's value stays.
            ->mapWithKeys(fn (string $scheme) => [$scheme => $this->withReadableText([
                ...$this->sanitize($preset[$scheme] ?? []),
                ...$this->sanitize($theme['colors'][$scheme] ?? []),
            ])])
            ->all();
    }

    /**
     * A background changed without its text colour gets white or near-black
     * text, whichever is more readable, so a new palette stays legible.
     *
     * @param  array<string, string>  $colors
     * @return array<string, string>
     */
    private function withReadableText(array $colors): array
    {
        $tokens = array_flip(config('engine.theme_tokens'));

        foreach ($colors as $token => $value) {
            $foreground = $token.'-foreground';
            if (isset($tokens[$foreground]) && ! isset($colors[$foreground]) && ($text = Contrast::textOn($value))) {
                $colors[$foreground] = $text;
            }
        }

        return $colors;
    }

    /** The <style> body overriding the defaults in app.css; empty when nothing changes. */
    public function css(): string
    {
        $colors = $this->colors();
        $root = $this->declarations($colors['light']);

        $radius = $this->settings->get('theme.radius');
        if (is_string($radius) && preg_match(self::LENGTH, $radius)) {
            $root .= "--radius:{$radius};";
        }

        $root .= '--font-sans:'.$this->fontStack().';';

        $css = ":root{{$root}}";
        if ($colors['dark'] !== []) {
            $css .= '.dark{'.$this->declarations($colors['dark']).'}';
        }

        return $css;
    }

    /** Theme font first, then the Arabic font, then generic fallbacks and emoji. */
    public function fontStack(): string
    {
        return implode(', ', array_filter([
            $this->font()['family'] ?? null,
            config('engine.arabic_font.family'),
            'ui-sans-serif, system-ui, sans-serif',
            "'Apple Color Emoji', 'Segoe UI Emoji', 'Noto Color Emoji'",
        ]));
    }

    /**
     * Bunny Fonts stylesheet URL for the active font plus the Arabic font.
     * The stylesheet declares unicode ranges, so browsers only download the
     * Arabic files when Arabic text is actually shown.
     */
    public function fontUrl(): ?string
    {
        $families = array_filter([$this->font()['bunny'] ?? null, config('engine.arabic_font.bunny')]);

        return $families === [] ? null : 'https://fonts.bunny.net/css?family='.implode('|', $families).'&display=swap';
    }

    /**
     * Identity shared with every page.
     *
     * @return array{name: string, tagline: string|null, logo: string|null}
     */
    public function identity(?string $locale = null): array
    {
        $identity = $this->settings->get('identity');
        $locale ??= app()->getLocale();

        return [
            'name' => $this->localized($identity['name'] ?? null, $locale) ?? config('app.name'),
            'tagline' => $this->localized($identity['tagline'] ?? null, $locale),
            'logo' => filled($identity['logo'] ?? null) ? Storage::disk('public')->url($identity['logo']) : config('engine.default_logo'),
        ];
    }

    /**
     * @return array{family: string|null, bunny: string|null}
     */
    private function font(): array
    {
        $fonts = config('engine.fonts');

        return $fonts[$this->settings->get('theme.font')] ?? $fonts['instrument'];
    }

    /**
     * @param  array<string, mixed>  $colors
     * @return array<string, string>
     */
    private function sanitize(array $colors): array
    {
        $allowed = array_flip(config('engine.theme_tokens'));

        return collect($colors)
            ->filter(fn ($value, $token) => isset($allowed[$token]) && is_string($value) && preg_match(self::COLOR, trim($value)))
            ->map(fn (string $value) => trim($value))
            ->all();
    }

    /**
     * @param  array<string, string>  $colors
     */
    private function declarations(array $colors): string
    {
        return collect($colors)->map(fn (string $value, string $token) => "--{$token}:{$value};")->implode('');
    }

    private function localized(mixed $value, string $locale): ?string
    {
        if (is_string($value)) {
            return $value;
        }

        if (! is_array($value)) {
            return null;
        }

        return $value[$locale] ?? $value[config('app.fallback_locale')] ?? collect($value)->first(fn ($v) => filled($v));
    }
}
