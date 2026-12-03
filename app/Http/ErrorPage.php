<?php

namespace App\Http;

use App\Services\Theme;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Shows HTTP errors as a themed, translated page instead of the framework's
 * default. JSON callers (offline sync, media picker) keep JSON responses,
 * and server errors keep the debug page while APP_DEBUG is on.
 */
class ErrorPage
{
    private const STATUSES = [403, 404, 429, 500, 503];

    public static function respond(Response $response, Throwable $e, Request $request): Response
    {
        $status = $response->getStatusCode();

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return $response;
        }

        // Expired form (CSRF): back to the page with a message rather than an error screen.
        if ($status === 419) {
            return back()->with('error', __('ui.errors.419.text'));
        }

        $status = $status > 500 && $status !== 503 ? 500 : $status;
        if (! in_array($status, self::STATUSES, true) || ($status === 500 && config('app.debug'))) {
            return $response;
        }

        try {
            $identity = app(Theme::class)->identity();
        } catch (Throwable) {
            $identity = ['name' => config('app.name'), 'tagline' => null, 'logo' => config('engine.default_logo')]; // database unavailable
        }

        return Inertia::render('error', [
            'status' => $status,
            'title' => __("ui.errors.$status.title"),
            'text' => __("ui.errors.$status.text"),
            'labels' => ['home' => __('ui.common.back_home'), 'reload' => __('ui.errors.reload')],
            'site' => $identity,
        ])->toResponse($request)->setStatusCode($status);
    }
}
