<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MapLocation extends Model
{
    use HasTranslations;

    protected $fillable = ['world_map_id', 'slug', 'name', 'description', 'x', 'y', 'zone', 'icon', 'mission_id', 'sort'];

    protected array $translatable = ['name', 'description'];

    protected function casts(): array
    {
        return ['x' => 'float', 'y' => 'float', 'zone' => 'array'];
    }

    public function map(): BelongsTo
    {
        return $this->belongsTo(WorldMap::class, 'world_map_id');
    }

    public function mission(): BelongsTo
    {
        return $this->belongsTo(Mission::class);
    }
}
