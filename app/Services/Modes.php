<?php

namespace App\Services;

/**
 * Which presentation modes and optional features are switched on.
 */
class Modes
{
    public const ALL = ['platform', 'story', 'map', 'portal'];

    public function __construct(private readonly Settings $settings) {}

    /** A presentation mode, or one of the features gamification, leaderboard, offline and offline_missions. */
    public function enabled(string $mode): bool
    {
        return match ($mode) {
            'gamification' => (bool) $this->settings->get('gamification.enabled', false),
            'leaderboard' => $this->enabled('gamification') && (bool) $this->settings->get('gamification.leaderboard', false),
            'offline' => (bool) $this->settings->get('offline.enabled', false),
            'offline_missions' => $this->enabled('offline') && (bool) $this->settings->get('offline.missions', false),
            default => in_array($mode, self::ALL, true) && (bool) $this->settings->get("modes.{$mode}", false),
        };
    }

    /**
     * @return array<string, bool>
     */
    public function toArray(): array
    {
        return collect([...self::ALL, 'gamification', 'leaderboard', 'offline', 'offline_missions'])
            ->mapWithKeys(fn (string $mode) => [$mode => $this->enabled($mode)])
            ->all();
    }
}
