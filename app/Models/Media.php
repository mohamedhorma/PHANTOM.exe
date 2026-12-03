<?php

namespace App\Models;

use App\Enums\MediaType;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    use HasTranslations;

    protected $fillable = ['disk', 'path', 'original_name', 'mime_type', 'size', 'type', 'alt', 'width', 'height', 'uploaded_by'];

    protected array $translatable = ['alt'];

    protected function casts(): array
    {
        return ['type' => MediaType::class];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** Public URL, or null for files on a private disk. */
    public function url(): ?string
    {
        return $this->disk === 'public' ? Storage::disk('public')->url($this->path) : null;
    }

    /**
     * What pages need to display the file; null when it is not public.
     *
     * @return array{url: string, type: string, mime: string, alt: string, width: int|null, height: int|null}|null
     */
    public function present(): ?array
    {
        $url = $this->url();

        return $url === null ? null : [
            'url' => $url,
            'type' => $this->type->value,
            'mime' => $this->mime_type,
            'alt' => $this->translate('alt') ?? '',
            'width' => $this->width,
            'height' => $this->height,
        ];
    }
}
