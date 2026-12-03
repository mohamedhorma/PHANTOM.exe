<?php

namespace App\Models;

use App\Models\Concerns\HasContentBlocks;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Page extends Model
{
    use HasContentBlocks, HasFactory, HasTranslations, Publishable;

    protected $fillable = ['slug', 'title', 'excerpt', 'cover_media_id', 'status', 'published_at', 'sort'];

    protected array $translatable = ['title', 'excerpt'];

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }
}
