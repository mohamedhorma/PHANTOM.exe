<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitMissionRequest;
use App\Missions\MissionEngine;
use App\Models\Mission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The mission endpoints shared by every presentation mode. They answer JSON
 * to API/offline-sync clients and redirect back (with the result) to Inertia pages.
 */
class MissionAttemptController extends Controller
{
    public function __construct(private readonly MissionEngine $engine) {}

    public function start(Request $request, Mission $mission): JsonResponse|RedirectResponse
    {
        $progress = $this->engine->start($request->user(), $mission);

        $data = ['status' => $progress->status->value, 'started_at' => $progress->started_at?->toIso8601String()];

        return $request->expectsJson() && ! $request->header('X-Inertia')
            ? response()->json($data)
            : back()->with('missionStarted', $data);
    }

    public function submit(SubmitMissionRequest $request, Mission $mission): JsonResponse|RedirectResponse
    {
        $input = $request->safe()->except('client_id');
        if ($request->hasFile('file')) {
            $input['file'] = $request->file('file');
        }

        $result = $this->engine->submit($request->user(), $mission, $input, $request->validated('client_id'));

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json($result->toArray(), $result->duplicate ? 200 : 201);
        }

        return back()
            ->with('missionResult', $result->toArray())
            ->with($result->passed ? 'success' : 'error', __($result->passed ? 'ui.missions.passed' : 'ui.missions.failed'));
    }
}
