<?php

namespace App\Http\Controllers;

use App\Services\Modes;
use App\Services\Theme;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

/**
 * Installable app: web manifest, service worker and the offline fallback page.
 * The worker is served from the site root so it controls every page; its
 * content changes with each build, which makes browsers install the update.
 */
class PwaController extends Controller
{
    /** Default primary colour of resources/css/app.css, used when the theme colour is not a hex value. */
    private const DEFAULT_COLOR = '#1f6aaf';

    public function manifest(Theme $theme): JsonResponse
    {
        $identity = $theme->identity();
        $primary = $theme->colors()['light']['primary'] ?? null;
        $color = is_string($primary) && preg_match('/^#[0-9a-f]{6}$/i', $primary) ? $primary : self::DEFAULT_COLOR;

        return response()->json([
            'name' => $identity['name'],
            'short_name' => mb_strimwidth($identity['name'], 0, 12, '…'),
            'description' => $identity['tagline'],
            'lang' => app()->getLocale(),
            'dir' => config('engine.locales.'.app()->getLocale().'.dir', 'ltr'),
            'start_url' => '/dashboard',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#ffffff',
            'theme_color' => $color,
            'icons' => [
                ['src' => '/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => '/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => '/icons/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function serviceWorker(Modes $modes): Response
    {
        // Switched off: a worker that removes itself and its caches from browsers that installed it.
        if (! $modes->enabled('offline')) {
            $script = "self.addEventListener('install',()=>self.skipWaiting());"
                ."self.addEventListener('activate',e=>e.waitUntil(caches.keys().then(k=>Promise.all(k.map(n=>caches.delete(n))))"
                .'.then(()=>self.registration.unregister())));';

            return $this->javascript($script);
        }

        $precache = [route('offline', absolute: false), '/manifest.webmanifest', '/icons/icon-192.png', ...$this->buildAssets()];
        $template = File::get(resource_path('pwa/service-worker.js'));
        $version = substr(md5(implode('|', $precache).md5($template).app()->getLocale()), 0, 12);

        $header = 'const VERSION = '.json_encode($version).";\n"
            .'const PRECACHE = '.json_encode(array_values(array_unique($precache)), JSON_UNESCAPED_SLASHES).";\n"
            .'const OFFLINE_URL = '.json_encode(route('offline', absolute: false), JSON_UNESCAPED_SLASHES).";\n";

        return $this->javascript($header.$template);
    }

    public function offline(): View
    {
        return view('offline', ['identity' => app(Theme::class)->identity()]);
    }

    /**
     * Built JS and CSS files from Vite's manifest, except administration
     * pages (players do not need them offline).
     *
     * @return list<string>
     */
    private function buildAssets(): array
    {
        $path = public_path('build/manifest.json');
        if (! is_file($path)) {
            return []; // dev server: nothing built to precache
        }

        $files = [];
        foreach (json_decode(File::get($path), true) ?? [] as $source => $chunk) {
            if (str_starts_with($source, 'resources/js/pages/admin/')) {
                continue;
            }
            foreach ([$chunk['file'] ?? null, ...($chunk['css'] ?? [])] as $file) {
                if (is_string($file)) {
                    $files[] = '/build/'.$file;
                }
            }
        }

        return $files;
    }

    private function javascript(string $script): Response
    {
        return response($script, 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            // Always revalidated, so a new build is picked up on the next visit.
            'Cache-Control' => 'no-cache',
            'Service-Worker-Allowed' => '/',
        ]);
    }
}
