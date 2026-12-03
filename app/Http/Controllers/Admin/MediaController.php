<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Field;
use App\Enums\MediaType;
use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\MediaLibrary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public media library. Files players hand in for missions live on
 * the private disk and never show up here.
 */
class MediaController extends Controller
{
    private const PER_PAGE = 24;

    /** The library page, or JSON for the media picker in forms. */
    public function index(Request $request): Response|JsonResponse
    {
        $query = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'array'],
            'type.*' => [Rule::enum(MediaType::class)],
        ]);

        $media = Media::query()
            ->where('disk', 'public')
            ->when($query['type'] ?? null, fn ($q, array $types) => $q->whereIn('type', $types))
            ->when($query['search'] ?? null, fn ($q, string $search) => $q->where(fn ($q) => $q
                ->where('original_name', 'like', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%')
                ->orWhere('alt', 'like', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%')))
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Media $media) => self::item($media));

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json($media);
        }

        return Inertia::render('admin/media/index', [
            'media' => $media,
            'query' => ['search' => $query['search'] ?? '', 'type' => $query['type'][0] ?? null],
            'types' => collect(config('engine.media.types'))->map(fn (array $rules, string $type) => [
                'value' => $type,
                'label' => Field::ui("admin.media.types.{$type}"),
                'max_kb' => $rules['max_kb'],
            ])->values(),
        ]);
    }

    public function store(Request $request, MediaLibrary $library): RedirectResponse|JsonResponse
    {
        $request->validate([
            'files' => ['required', 'array', 'max:10'],
            'files.*' => ['required', 'file'],
            'types' => ['nullable', 'array'],
            'types.*' => [Rule::enum(MediaType::class)],
        ]);

        $allowed = $request->filled('types') ? array_map(fn (string $type) => MediaType::from($type), $request->input('types')) : null;
        $stored = [];

        try {
            foreach ($request->file('files') as $index => $file) {
                $stored[] = $library->store($file, $request->user(), $allowed, 'public', "files.{$index}");
            }
        } catch (ValidationException $e) {
            // Keep what was already stored, report the file that failed.
            if ($stored !== [] && ! $request->wantsJson()) {
                return back()->withErrors($e->errors())->with('success', __('ui.admin.media.uploaded', ['count' => count($stored)]));
            }
            throw $e;
        }

        if ($request->wantsJson()) {
            return response()->json(['data' => array_map(fn (Media $media) => self::item($media), $stored)], 201);
        }

        return back()->with('success', __('ui.admin.media.uploaded', ['count' => count($stored)]));
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        abort_unless($media->disk === 'public', 404);

        $field = Field::text('alt')->translatable();
        $request->validate($field->validation('alt', $request->input('alt')));
        $media->update(['alt' => $field->normalize($request->input('alt'))]);

        return back()->with('success', __('ui.admin.saved', ['name' => $media->original_name]));
    }

    public function destroy(Media $media): RedirectResponse
    {
        abort_unless($media->disk === 'public', 404);

        Storage::disk($media->disk)->delete($media->path);
        $media->delete();

        return back()->with('success', __('ui.admin.deleted', ['name' => $media->original_name]));
    }

    /**
     * @return array<string, mixed>
     */
    public static function item(Media $media): array
    {
        return [
            'id' => $media->id,
            'url' => $media->url(),
            'type' => $media->type->value,
            'mime' => $media->mime_type,
            'name' => $media->original_name,
            'size' => $media->size,
            'width' => $media->width,
            'height' => $media->height,
            'alt' => Field::text('alt')->translatable()->present($media->alt),
            'created_at' => $media->created_at?->toIso8601String(),
        ];
    }
}
