<?php

use App\Admin\Resources\Articles;
use App\Admin\Resources\Badges;
use App\Admin\Resources\Categories;
use App\Admin\Resources\Chapters;
use App\Admin\Resources\Characters;
use App\Admin\Resources\Locations;
use App\Admin\Resources\Maps;
use App\Admin\Resources\Missions;
use App\Admin\Resources\Pages;
use App\Admin\Resources\Scenes;
use App\Admin\Resources\Stories;
use App\Missions\Evaluators\AcknowledgeEvaluator;
use App\Missions\Evaluators\AnswerEvaluator;
use App\Missions\Evaluators\QuizEvaluator;
use App\Missions\Evaluators\UploadEvaluator;

/*
|--------------------------------------------------------------------------
| Engine configuration
|--------------------------------------------------------------------------
|
| Defaults for everything the team adapts to the competition theme. The
| groups under "settings" can be overridden at runtime from the database
| (App\Services\Settings), so changing the event identity is configuration,
| not a code change.
|
*/

return [

    /*
     | Supported interface languages. `dir` drives the <html dir> attribute.
     */
    'locales' => [
        'fr' => ['name' => 'Français', 'dir' => 'ltr'],
        'en' => ['name' => 'English', 'dir' => 'ltr'],
        'ar' => ['name' => 'العربية', 'dir' => 'rtl'],
    ],

    'default_locale' => env('APP_LOCALE', 'fr'),

    /*
     | Runtime-editable groups (database overrides are merged over these).
     */
    // Logo shown while none is uploaded in Administration > Settings (a file in public/), or null for the built-in mark.
    'default_logo' => '/images/logo.webp',

    // Local development only: pre-fills the login form with a seeded account set in .env
    // (DEMO_LOGIN_EMAIL / DEMO_LOGIN_PASSWORD). Ignored unless APP_ENV=local.
    'demo_login' => [
        'email' => env('DEMO_LOGIN_EMAIL'),
        'password' => env('DEMO_LOGIN_PASSWORD'),
    ],

    'settings' => [

        // Presentation modes. Platform is the default experience.
        'modes' => [
            'platform' => true,
            'story' => false,
            'map' => false,
            'portal' => false,
        ],

        'gamification' => [
            'enabled' => true,
            'leaderboard' => true,
            // XP needed to reach level 2, 3, 4... (level 1 starts at 0).
            'level_thresholds' => [100, 250, 500, 1000, 2000, 4000],
        ],

        // Installable app (service worker) and offline mission completion.
        'offline' => [
            'enabled' => true,
            // Missions without a time limit can be answered offline and synced later.
            'missions' => true,
        ],

        'identity' => [
            'name' => ['fr' => 'PHANTOM.exe', 'en' => 'PHANTOM.exe', 'ar' => 'PHANTOM.exe'],
            'tagline' => null,
            // Path on the public disk of a logo uploaded in Administration; null shows default_logo.
            'logo' => null,
        ],

        'theme' => [
            'preset' => 'default',
            'font' => 'instrument',
            'radius' => '0.5rem',
            // Per-token overrides on top of the preset, e.g. ['light' => ['primary' => '#7c3aed']].
            'colors' => ['light' => [], 'dark' => []],
        ],
    ],

    /*
     | Colour tokens a theme may set. Anything else is ignored.
     */
    'theme_tokens' => [
        'background', 'foreground', 'card', 'card-foreground', 'popover', 'popover-foreground',
        'primary', 'primary-foreground', 'secondary', 'secondary-foreground', 'muted', 'muted-foreground',
        'accent', 'accent-foreground', 'destructive', 'destructive-foreground', 'success', 'success-foreground',
        'border', 'input', 'ring', 'chart-1', 'chart-2', 'chart-3', 'chart-4', 'chart-5',
        'sidebar-background', 'sidebar-foreground', 'sidebar-primary', 'sidebar-primary-foreground',
        'sidebar-accent', 'sidebar-accent-foreground', 'sidebar-border', 'sidebar-ring',
    ],

    /*
     | Ready-made palettes. "default" matches resources/css/app.css, so it
     | needs no overrides; other presets only list what they change.
     */
    'theme_presets' => [
        'default' => ['light' => [], 'dark' => []],
        'ocean' => [
            'light' => [
                'primary' => 'hsl(199, 89%, 38%)', 'ring' => 'hsl(199, 89%, 38%)', 'secondary' => 'hsl(174, 72%, 33%)',
                'accent' => 'hsl(199, 80%, 95%)', 'accent-foreground' => 'hsl(199, 89%, 28%)',
                'sidebar-primary' => 'hsl(199, 89%, 38%)', 'sidebar-ring' => 'hsl(199, 89%, 38%)',
            ],
            'dark' => [
                'primary' => 'hsl(199, 89%, 58%)', 'ring' => 'hsl(199, 89%, 58%)', 'secondary' => 'hsl(174, 62%, 45%)',
                'sidebar-primary' => 'hsl(199, 89%, 58%)', 'sidebar-ring' => 'hsl(199, 89%, 58%)',
            ],
        ],
        'sunset' => [
            'light' => [
                'primary' => 'hsl(14, 85%, 48%)', 'ring' => 'hsl(14, 85%, 48%)', 'secondary' => 'hsl(38, 92%, 45%)',
                'accent' => 'hsl(24, 90%, 95%)', 'accent-foreground' => 'hsl(14, 85%, 35%)',
                'sidebar-primary' => 'hsl(14, 85%, 48%)', 'sidebar-ring' => 'hsl(14, 85%, 48%)',
            ],
            'dark' => [
                'primary' => 'hsl(14, 85%, 60%)', 'ring' => 'hsl(14, 85%, 60%)', 'secondary' => 'hsl(38, 92%, 55%)',
                'sidebar-primary' => 'hsl(14, 85%, 60%)', 'sidebar-ring' => 'hsl(14, 85%, 60%)',
            ],
        ],
    ],

    /*
     | Font choices (loaded from Bunny Fonts). The Arabic font is placed right
     | after the theme font, so Arabic text never falls back to a system font.
     */
    'fonts' => [
        'instrument' => ['family' => "'Instrument Sans'", 'bunny' => 'instrument-sans:400,500,600'],
        'inter' => ['family' => "'Inter'", 'bunny' => 'inter:400,500,600'],
        'system' => ['family' => null, 'bunny' => null],
    ],
    'arabic_font' => ['family' => "'Cairo'", 'bunny' => 'cairo:400,500,600'],

    /*
     | Upload rules per media type (max size in kilobytes).
     */
    'media' => [
        'disk' => 'public',
        // Larger photos are scaled down on upload (longest side, in pixels) to keep pages light. null keeps originals.
        'max_image_dimension' => (int) env('MEDIA_MAX_IMAGE_DIMENSION', 2000) ?: null,
        'types' => [
            'image' => ['mimes' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif'], 'max_kb' => 5120],
            'svg' => ['mimes' => ['image/svg+xml'], 'max_kb' => 1024],
            'video' => ['mimes' => ['video/mp4', 'video/webm'], 'max_kb' => 51200],
            'audio' => ['mimes' => ['audio/mpeg', 'audio/ogg', 'audio/wav', 'audio/webm'], 'max_kb' => 10240],
            'document' => ['mimes' => ['application/pdf', 'text/plain', 'text/markdown'], 'max_kb' => 10240],
            'model' => ['mimes' => ['model/gltf-binary', 'model/gltf+json', 'application/octet-stream'], 'extensions' => ['glb', 'gltf'], 'max_kb' => 20480],
        ],
    ],

    /*
     | Mission evaluators by type. Add a class implementing
     | App\Missions\Contracts\Evaluator to support a new kind of mission.
     */
    'mission_evaluators' => [
        'quiz' => QuizEvaluator::class,
        'puzzle' => AnswerEvaluator::class,
        'upload' => UploadEvaluator::class,
        'reading' => AcknowledgeEvaluator::class,
        'exploration' => AcknowledgeEvaluator::class,
        'interactive' => AcknowledgeEvaluator::class,
        'external' => AcknowledgeEvaluator::class,
        'custom' => AcknowledgeEvaluator::class,
    ],

    /*
     | Content types managed by the generic admin screens, in menu order.
     | A new type only needs a class extending App\Admin\Resource.
     */
    'admin_resources' => [
        Pages::class,
        Articles::class,
        Categories::class,
        Missions::class,
        Badges::class,
        Stories::class,
        Chapters::class,
        Scenes::class,
        Characters::class,
        Maps::class,
        Locations::class,
    ],

    // Extra seconds allowed after a time limit, to absorb network latency.
    'time_limit_grace_seconds' => 5,

];
