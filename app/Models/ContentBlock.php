<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A typed block of content (rich_text, image, video, callout, quote, embed,
 * stats, timeline...). `data` holds the block fields; text fields inside it
 * are locale-keyed objects like any translatable attribute.
 */
class ContentBlock extends Model
{
    protected $fillable = ['type', 'data', 'sort'];

    protected function casts(): array
    {
        return ['data' => 'array'];
    }

    public function blockable(): MorphTo
    {
        return $this->morphTo();
    }
}
