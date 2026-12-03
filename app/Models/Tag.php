<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Tag extends Model
{
    use HasTranslations;

    protected $fillable = ['slug', 'name'];

    protected array $translatable = ['name'];

    public function articles(): MorphToMany
    {
        return $this->morphedByMany(Article::class, 'taggable');
    }

    public function missions(): MorphToMany
    {
        return $this->morphedByMany(Mission::class, 'taggable');
    }
}
