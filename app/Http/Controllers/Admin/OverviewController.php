<?php

namespace App\Http\Controllers\Admin;

use App\Admin\AdminResources;
use App\Admin\Resource;
use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\MissionSubmission;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Administration home: every content type with its count, grouped by module. */
class OverviewController extends Controller
{
    public function __invoke(Request $request, AdminResources $resources): Response
    {
        $groups = collect($resources->all())
            ->filter(fn (Resource $resource) => $request->user()->can($resource->ability()))
            ->map(fn (Resource $resource) => [...AdminResources::meta($resource), 'count' => $resource->model()::query()->count()])
            ->groupBy('group')
            ->map(fn ($items, string $group) => ['key' => $group, 'items' => $items->values()])
            ->values();

        return Inertia::render('admin/index', [
            'groups' => $groups,
            'stats' => [
                'users' => User::query()->count(),
                'submissions' => MissionSubmission::query()->count(),
                'media' => Media::query()->where('disk', 'public')->count(),
            ],
        ]);
    }
}
