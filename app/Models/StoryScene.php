<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * lines:   [{"character": "guide" | null, "text": {"fr": "..."}}]
 * choices: [{"id": "a", "label": {"fr": "..."} | null, "to": "next-scene-key"}]
 */
class StoryScene extends Model
{
    use HasTranslations;

    protected $fillable = ['story_id', 'chapter_id', 'key', 'title', 'background_media_id', 'transition', 'lines', 'choices', 'mission_id', 'is_ending', 'sort'];

    protected array $translatable = ['title'];

    protected function casts(): array
    {
        return ['lines' => 'array', 'choices' => 'array', 'is_ending' => 'boolean'];
    }

    public function story(): BelongsTo
    {
        return $this->belongsTo(Story::class);
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(StoryChapter::class);
    }

    public function background(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'background_media_id');
    }

    public function mission(): BelongsTo
    {
        return $this->belongsTo(Mission::class);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function choice(string $id): ?array
    {
        return collect($this->choices ?? [])->firstWhere('id', $id);
    }
}
