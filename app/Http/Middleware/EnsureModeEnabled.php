<?php

namespace App\Http\Middleware;

use App\Services\Modes;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route guard for optional modules: `->middleware('mode:story')`.
 * A disabled mode answers 404, as if the module did not exist.
 */
class EnsureModeEnabled
{
    public function __construct(private readonly Modes $modes) {}

    public function handle(Request $request, Closure $next, string $mode): Response
    {
        abort_unless($this->modes->enabled($mode), 404);

        return $next($request);
    }
}
