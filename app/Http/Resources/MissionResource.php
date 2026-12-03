<?php

namespace App\Http\Resources;

use App\Missions\MissionEngine;
use App\Models\Mission;
use App\Models\MissionProgress;
use App\Support\Localized;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A mission as players see it: text in the current language and only the
 * public part of its config (never the answers). `summary()` leaves the
 * config out for lists, maps and stories.
 *
 * @mixin Mission
 */
class MissionResource extends JsonResource
{
    private bool $withConfig = true;

    public function summary(): static
    {
        $this->withConfig = false;

        return $this;
    }

    public function toArray(Request $request): array
    {
        /** @var MissionProgress|null $progress */
        $progress = $this->relationLoaded('userProgress') ? $this->getRelation('userProgress') : null;

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            ...$this->translated(),
            'type' => $this->type->value,
            'difficulty' => $this->difficulty->value,
            'xp_reward' => $this->xp_reward,
            'time_limit_seconds' => $this->time_limit_seconds,
            'config' => $this->when($this->withConfig, fn () => Localized::resolve(
                app(MissionEngine::class)->evaluator($this->resource)->publicConfig($this->resource)
            )),
            'locked' => (bool) ($this->locked ?? false),
            'progress' => $progress ? [
                'status' => $progress->status->value,
                'best_score' => $progress->best_score,
                'attempts' => $progress->attempts,
                'started_at' => $progress->started_at?->toIso8601String(),
                'completed_at' => $progress->completed_at?->toIso8601String(),
            ] : null,
        ];
    }
}
