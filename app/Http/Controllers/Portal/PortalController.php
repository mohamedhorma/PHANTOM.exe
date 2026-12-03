<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Services\ContentRenderer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortalController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
        ]);

        $articles = Article::query()
            ->published()
            ->with(['category', 'cover'])
            ->when($filters['q'] ?? null, function (Builder $query, string $term) {
                // Translations are stored as UTF-8 JSON text, so LIKE matches any language.
                $like = '%'.addcslashes($term, '\\%_').'%';
                $query->where(fn (Builder $q) => $q->where('title', 'like', $like)->orWhere('excerpt', 'like', $like));
            })
            ->when($filters['category'] ?? null, fn (Builder $query, string $slug) => $query->whereHas('category', fn (Builder $q) => $q->where('slug', $slug)))
            ->latest('published_at')
            ->latest('id')
            ->paginate(9)
            ->withQueryString()
            ->through(fn (Article $article) => $this->card($article));

        $categories = Category::query()
            ->withCount(['articles' => fn (Builder $q) => $q->published()])
            ->orderBy('sort')
            ->get()
            ->filter(fn (Category $category) => $category->articles_count > 0)
            ->map(fn (Category $category) => ['slug' => $category->slug, 'name' => $category->translate('name'), 'count' => $category->articles_count])
            ->values();

        return Inertia::render('portal/index', [
            'articles' => $articles,
            'categories' => $categories,
            'filters' => (object) array_filter($filters),
            'total' => Article::query()->published()->count(),
        ]);
    }

    public function show(Article $article, ContentRenderer $renderer): Response
    {
        abort_unless($article->isPublished(), 404);

        $article->load('category', 'cover', 'blocks');

        return Inertia::render('portal/article', [
            'article' => [
                ...$this->card($article),
                'blocks' => $renderer->blocks($article->blocks),
            ],
            'related' => Article::query()
                ->published()
                ->whereKeyNot($article->id)
                ->when($article->category_id, fn (Builder $q, int $id) => $q->where('category_id', $id))
                ->with(['category', 'cover'])
                ->latest('published_at')
                ->limit(3)
                ->get()
                ->map(fn (Article $related) => $this->card($related)),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function card(Article $article): array
    {
        return [
            'slug' => $article->slug,
            ...$article->translated(),
            'category' => $article->category ? ['slug' => $article->category->slug, 'name' => $article->category->translate('name')] : null,
            'cover' => $article->cover?->present(),
            'published_at' => $article->published_at?->toIso8601String(),
        ];
    }
}
