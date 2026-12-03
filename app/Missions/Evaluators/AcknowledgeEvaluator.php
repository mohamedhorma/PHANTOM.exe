<?php

namespace App\Missions\Evaluators;

use App\Missions\Contracts\Evaluator;
use App\Missions\Evaluation;
use App\Models\Mission;
use App\Models\User;

/**
 * Reading, exploration, interactive, external and custom missions: the
 * player (or the interactive module) declares completion.
 */
class AcknowledgeEvaluator implements Evaluator
{
    /** Config keys never sent to players, whatever the mission type. */
    public const SECRET_KEYS = ['answer', 'answers', 'solution', 'solutions', 'secret'];

    public function evaluate(Mission $mission, array $input, User $user): Evaluation
    {
        // Interactive modules may report a score; keep it within 0–100.
        $score = isset($input['score']) && is_numeric($input['score']) ? max(0, min(100, (int) $input['score'])) : null;
        $passPercent = $mission->setting('pass_percent');

        $passed = $passPercent === null || $score === null || $score >= $passPercent;

        return new Evaluation($passed, $score, [], array_filter(['score' => $score], fn ($v) => $v !== null));
    }

    public function publicConfig(Mission $mission): array
    {
        return collect($mission->config ?? [])->except(self::SECRET_KEYS)->all();
    }
}
