<?php

namespace App\Missions;

/**
 * The outcome of checking one submission.
 */
final readonly class Evaluation
{
    /**
     * @param  int|null  $score  0–100 when the mission is scored
     * @param  array<string, mixed>  $feedback  shown to the player
     * @param  array<string, mixed>  $payload  what is stored with the submission
     */
    public function __construct(
        public bool $passed,
        public ?int $score = null,
        public array $feedback = [],
        public array $payload = [],
    ) {}

    public static function failed(string $reason): self
    {
        return new self(false, null, ['reason' => $reason]);
    }
}
