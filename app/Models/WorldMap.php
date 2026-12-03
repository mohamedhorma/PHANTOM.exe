<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorldMap extends Model
{
    use HasTranslations, Publishable;

    protected $fillable = ['slug', 'title', 'description', 'background_media_id', 'width', 'height', 'status', 'published_at', 'sort'];

    protected array $translatable = ['title', 'description'];

    protected function casts(): array
    {
        return ['width' => 'integer', 'height' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function locations(): HasMany
    {
        return $this->hasMany(MapLocation::class)->orderBy('sort');
    }

    public function background(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'background_media_id');
    }
}
