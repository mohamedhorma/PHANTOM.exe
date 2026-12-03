<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Builds the main navigation from the enabled modes. A mode's entry appears
 * once its route exists, so Phase 3 modules only need to register routes.
 */
class Navigation
{
    /**
     * Candidate entries: [mode or feature, route name, label key, icon name].
     */
    private const ITEMS = [
        ['platform', 'dashboard', 'nav.dashboard', 'layout-grid'],
        ['platform', 'missions.index', 'nav.missions', 'target'],
        ['story', 'story.index', 'nav.story', 'book-open'],
        ['map', 'map.index', 'nav.map', 'map'],
        ['portal', 'portal.index', 'nav.portal', 'newspaper'],
        ['leaderboard', 'leaderboard', 'nav.leaderboard', 'trophy'],
        ['offline', 'offline.index', 'nav.offline', 'download'],
    ];

    /**
     * Administration entries: [ability, route name, label key, icon name].
     */
    private const ADMIN_ITEMS = [
        ['manage-content', 'admin.index', 'nav.content', 'layout-list'],
        ['manage-content', 'admin.media.index', 'nav.media', 'image'],
        ['manage-settings', 'admin.translations.index', 'nav.translations', 'languages'],
        ['manage-settings', 'admin.settings.edit', 'nav.siteSettings', 'settings'],
        ['manage-users', 'admin.users.index', 'nav.users', 'users'],
    ];

    public function __construct(private readonly Modes $modes) {}

    /**
     * @return array<string, list<array{key: string, title: string, url: string, icon: string}>>
     */
    public function for(?User $user): array
    {
        $modes = $this->modes->toArray();

        $main = collect(self::ITEMS)
            ->filter(fn (array $item) => ($modes[$item[0]] ?? false) && Route::has($item[1]))
            ->map(fn (array $item) => $this->item($item[1], $item[2], $item[3]))
            ->values()
            ->all();

        $admin = collect(self::ADMIN_ITEMS)
            ->filter(fn (array $item) => $user?->can($item[0]))
            ->map(fn (array $item) => $this->item($item[1], $item[2], $item[3]))
            ->values()
            ->all();

        return ['main' => $main, 'admin' => $admin];
    }

    /**
     * @return array{key: string, title: string, url: string, icon: string}
     */
    private function item(string $route, string $label, string $icon): array
    {
        return ['key' => $route, 'title' => __("ui.{$label}"), 'url' => route($route, absolute: false), 'icon' => $icon];
    }
}
