<?php

namespace App\Missions;

use App\Enums\ProgressStatus;
use App\Models\Badge;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Collection;

/**
 * @implements Arrayable<string, mixed>
 */
final readonly class SubmissionResult implements Arrayable
{
    /**
     * @param  array<string, mixed>  $feedback
     * @param  Collection<int, Badge>  $badges  newly awarded
     */
    public function __construct(
        public bool $passed,
        public ?int $score,
        public array $feedback,
        public ProgressStatus $status,
        public int $xpAwarded = 0,
        public Collection $badges = new Collection,
        public bool $duplicate = false,
    ) {}

    public function toArray(): array
    {
        return [
            'passed' => $this->passed,
            'score' => $this->score,
            'feedback' => $this->feedback,
            'status' => $this->status->value,
            'xp_awarded' => $this->xpAwarded,
            'badges' => $this->badges->map(fn (Badge $badge) => [
                'slug' => $badge->slug,
                'name' => $badge->translate('name'),
                'icon' => $badge->icon,
            ])->all(),
            'duplicate' => $this->duplicate,
        ];
    }
}
