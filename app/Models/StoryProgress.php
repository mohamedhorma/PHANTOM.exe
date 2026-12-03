<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoryProgress extends Model
{
    protected $table = 'story_progress';

    protected $fillable = ['user_id', 'story_id', 'scene_key', 'history', 'completed_at'];

    protected function casts(): array
    {
        return ['history' => 'array', 'completed_at' => 'datetime'];
    }

    public function story(): BelongsTo
    {
        return $this->belongsTo(Story::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
