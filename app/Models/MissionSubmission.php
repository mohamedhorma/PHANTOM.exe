<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MissionSubmission extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'mission_id', 'client_id', 'payload', 'passed', 'score', 'feedback'];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'feedback' => 'array',
            'passed' => 'boolean',
            'score' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mission(): BelongsTo
    {
        return $this->belongsTo(Mission::class);
    }
}
