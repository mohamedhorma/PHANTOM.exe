<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoryChapter extends Model
{
    use HasTranslations;

    protected $fillable = ['story_id', 'title', 'sort'];

    protected array $translatable = ['title'];

    public function story(): BelongsTo
    {
        return $this->belongsTo(Story::class);
    }

    public function scenes(): HasMany
    {
        return $this->hasMany(StoryScene::class, 'chapter_id');
    }
}
