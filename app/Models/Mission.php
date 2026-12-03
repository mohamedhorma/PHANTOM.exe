<?php

namespace App\Models;

use App\Enums\Difficulty;
use App\Enums\MissionType;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Mission extends Model
{
    use HasFactory, HasTranslations, Publishable;

    protected $fillable = [
        'slug', 'title', 'description', 'instructions', 'type', 'difficulty', 'xp_reward',
        'time_limit_seconds', 'config', 'category_id', 'status', 'published_at', 'sort',
    ];

    protected array $translatable = ['title', 'description', 'instructions'];

    protected function casts(): array
    {
        return [
            'type' => MissionType::class,
            'difficulty' => Difficulty::class,
            'config' => 'array',
            'xp_reward' => 'integer',
            'time_limit_seconds' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** Missions that must be completed before this one unlocks. */
    public function dependencies(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'mission_dependencies', 'mission_id', 'depends_on_id');
    }

    public function dependents(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'mission_dependencies', 'depends_on_id', 'mission_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    public function progress(): HasMany
    {
        return $this->hasMany(MissionProgress::class);
    }

    /** A config value with dot-notation, e.g. config('quiz.pass_percent'). */
    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->config ?? [], $key, $default);
    }
}
