<?php

namespace App\Models;

use App\Models\Concerns\HasContentBlocks;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Article extends Model
{
    use HasContentBlocks, HasFactory, HasTranslations, Publishable;

    protected $fillable = ['slug', 'title', 'excerpt', 'category_id', 'cover_media_id', 'author_id', 'status', 'published_at'];

    protected array $translatable = ['title', 'excerpt'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }
}
