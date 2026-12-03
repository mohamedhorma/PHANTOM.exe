<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Story extends Model
{
    use HasTranslations, Publishable;

    protected $fillable = ['slug', 'title', 'description', 'cover_media_id', 'start_scene', 'xp_reward', 'status', 'published_at', 'sort'];

    protected array $translatable = ['title', 'description'];

    protected function casts(): array
    {
        return ['xp_reward' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(StoryChapter::class)->orderBy('sort');
    }

    public function scenes(): HasMany
    {
        return $this->hasMany(StoryScene::class)->orderBy('sort');
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function progress(): HasMany
    {
        return $this->hasMany(StoryProgress::class);
    }

    /** The configured start scene, or the first scene in order. */
    public function startSceneKey(): ?string
    {
        return $this->start_scene ?? $this->scenes()->value('key');
    }
}
