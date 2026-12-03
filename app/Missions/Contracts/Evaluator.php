<?php

namespace App\Missions\Contracts;

use App\Missions\Evaluation;
use App\Models\Mission;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Checks submissions for one kind of mission. Register implementations in
 * config('engine.mission_evaluators').
 */
interface Evaluator
{
    /**
     * @param  array<string, mixed>  $input  the player's submission
     *
     * @throws ValidationException when the submission is malformed
     */
    public function evaluate(Mission $mission, array $input, User $user): Evaluation;

    /**
     * Mission settings that are safe to send to players (never the answers).
     *
     * @return array<string, mixed>
     */
    public function publicConfig(Mission $mission): array;
}
