<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A speaker in stories; shared between stories. */
class Character extends Model
{
    use HasTranslations;

    protected $fillable = ['slug', 'name', 'avatar_media_id', 'color'];

    protected array $translatable = ['name'];

    public function avatar(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'avatar_media_id');
    }
}
