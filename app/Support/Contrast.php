<?php

namespace App\Support;

/**
 * WCAG contrast for theme colours (hex, rgb() and hsl() syntaxes), used to
 * keep text readable when a theme changes a background colour.
 */
final class Contrast
{
    public const LIGHT_TEXT = '#ffffff';

    public const DARK_TEXT = 'hsl(0, 0%, 9%)';

    /** Relative luminance (0–1), or null for a syntax we do not read (e.g. oklch). */
    public static function luminance(string $color): ?float
    {
        $rgb = self::rgb(trim($color));
        if ($rgb === null) {
            return null;
        }

        $channel = function (float $value): float {
            $value /= 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        };

        return 0.2126 * $channel($rgb[0]) + 0.7152 * $channel($rgb[1]) + 0.0722 * $channel($rgb[2]);
    }

    public static function ratio(string $a, string $b): ?float
    {
        $la = self::luminance($a);
        $lb = self::luminance($b);
        if ($la === null || $lb === null) {
            return null;
        }

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /** White or near-black, whichever reads better on the background; null if it cannot be read. */
    public static function textOn(string $background): ?string
    {
        $light = self::ratio($background, self::LIGHT_TEXT);
        $dark = self::ratio($background, self::DARK_TEXT);

        return $light === null || $dark === null ? null : ($light >= $dark ? self::LIGHT_TEXT : self::DARK_TEXT);
    }

    /**
     * @return array{0: float, 1: float, 2: float}|null
     */
    private static function rgb(string $color): ?array
    {
        if (preg_match('/^#([0-9a-f]{3,8})$/i', $color, $m)) {
            $hex = $m[1];
            if (strlen($hex) <= 4) {
                $hex = preg_replace('/(.)/', '$1$1', $hex);
            }

            return strlen($hex) >= 6 ? [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))] : null;
        }

        if (! preg_match('/^(rgba?|hsla?)\(\s*([^)]*)\)$/i', $color, $m)) {
            return null;
        }

        $parts = preg_split('/[\s,\/]+/', trim($m[2]), -1, PREG_SPLIT_NO_EMPTY);
        if (count($parts) < 3) {
            return null;
        }

        if (str_starts_with(strtolower($m[1]), 'rgb')) {
            return array_map(fn (string $p) => str_ends_with($p, '%') ? (float) $p * 2.55 : (float) $p, array_slice($parts, 0, 3));
        }

        [$h, $s, $l] = [fmod((float) $parts[0], 360) / 360, (float) $parts[1] / 100, (float) $parts[2] / 100];
        $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
        $p = 2 * $l - $q;
        $hue = function (float $t) use ($p, $q): float {
            $t = $t < 0 ? $t + 1 : ($t > 1 ? $t - 1 : $t);

            return match (true) {
                $t < 1 / 6 => $p + ($q - $p) * 6 * $t,
                $t < 1 / 2 => $q,
                $t < 2 / 3 => $p + ($q - $p) * (2 / 3 - $t) * 6,
                default => $p,
            };
        };

        return [$hue($h + 1 / 3) * 255, $hue($h) * 255, $hue($h - 1 / 3) * 255];
    }
}
