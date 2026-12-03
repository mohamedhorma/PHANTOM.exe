<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Gamification;
use App\Services\Modes;
use App\Services\Navigation;
use App\Services\Theme;
use App\Services\UiTranslations;
use App\Support\Localized;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $locale = app()->getLocale();
        $locales = config('engine.locales');
        $user = $request->user();
        $theme = app(Theme::class);
        $modes = app(Modes::class);
        $identity = $theme->identity($locale);

        return [
            ...parent::share($request),
            'name' => $identity['name'],
            'identity' => $identity,
            'modes' => $modes->toArray(),
            'navigation' => fn () => app(Navigation::class)->for($user),
            'gamification' => fn () => $user && $modes->enabled('gamification') ? app(Gamification::class)->summary($user) : null,
            'notifications' => fn () => $user ? $this->notifications($user) : null,
            'auth' => [
                'user' => $user,
                'can' => [
                    'manageContent' => $user?->can('manage-content') ?? false,
                    'manageSettings' => $user?->can('manage-settings') ?? false,
                    'manageUsers' => $user?->can('manage-users') ?? false,
                ],
            ],
            'locale' => $locale,
            'dir' => $locales[$locale]['dir'] ?? 'ltr',
            'locales' => collect($locales)
                ->map(fn (array $meta, string $code) => ['code' => $code, 'name' => $meta['name'], 'dir' => $meta['dir']])
                ->values(),
            // Interface strings for the active language (lang files + admin overrides).
            'translations' => fn () => app(UiTranslations::class)->for($locale),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'missionResult' => fn () => $request->session()->get('missionResult'),
            ],
        ];
    }

    /**
     * Unread count and the latest few notifications, as display-ready text.
     *
     * @return array{unread: int, items: list<array<string, mixed>>}
     */
    private function notifications(User $user): array
    {
        return [
            'unread' => $user->unreadNotifications()->count(),
            'items' => $user->notifications()->latest()->limit(6)->get()
                ->map(fn (DatabaseNotification $notification) => [
                    'id' => $notification->id,
                    'kind' => $notification->data['kind'] ?? 'info',
                    'icon' => $notification->data['icon'] ?? null,
                    'text' => match ($notification->data['kind'] ?? null) {
                        'badge' => __('ui.notifications.badge', ['name' => Localized::text($notification->data['name'] ?? null) ?? '']),
                        'level' => __('ui.notifications.level', ['level' => $notification->data['level'] ?? '']),
                        default => Localized::text($notification->data['text'] ?? null) ?? '',
                    },
                    'read' => $notification->read_at !== null,
                    'created_at' => $notification->created_at?->toIso8601String(),
                ])
                ->values()
                ->all(),
        ];
    }
}
