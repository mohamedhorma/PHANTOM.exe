<?php

namespace App\Models\Concerns;

use App\Models\ContentBlock;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasContentBlocks
{
    public function blocks(): MorphMany
    {
        return $this->morphMany(ContentBlock::class, 'blockable')->orderBy('sort');
    }
}
