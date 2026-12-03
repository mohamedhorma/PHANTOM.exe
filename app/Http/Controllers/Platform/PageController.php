<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\ContentRenderer;
use Inertia\Inertia;
use Inertia\Response;

/** Content pages ("About", rules, help, service pages...). */
class PageController extends Controller
{
    public function show(Page $page, ContentRenderer $renderer): Response
    {
        abort_unless($page->isPublished(), 404);

        return Inertia::render('pages/show', [
            'page' => [
                'slug' => $page->slug,
                ...$page->translated(),
                'cover' => $page->cover?->present(),
                'blocks' => $renderer->blocks($page->blocks),
            ],
        ]);
    }
}
