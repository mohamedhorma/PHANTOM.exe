<?php

namespace App\Missions\Evaluators;

use App\Missions\Contracts\Evaluator;
use App\Missions\Evaluation;
use App\Models\Mission;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Puzzles and riddles: the player types an answer that must match one of
 * config.answers. Matching ignores case, accents and extra spaces unless
 * config.strict is true.
 */
class AnswerEvaluator implements Evaluator
{
    public function evaluate(Mission $mission, array $input, User $user): Evaluation
    {
        $answer = Validator::make($input, ['answer' => ['required', 'string', 'max:500']])->validate()['answer'];

        $strict = (bool) $mission->setting('strict', false);
        $normalize = fn (string $value) => $strict ? trim($value) : $this->normalize($value);

        $accepted = collect($mission->setting('answers', []))->map(fn ($value) => $normalize((string) $value));
        $passed = $accepted->contains($normalize($answer));

        return new Evaluation($passed, $passed ? 100 : 0, [], ['answer' => $answer]);
    }

    public function publicConfig(Mission $mission): array
    {
        return collect($mission->config ?? [])->except([...AcknowledgeEvaluator::SECRET_KEYS, 'strict'])->all();
    }

    private function normalize(string $value): string
    {
        return Str::of(Str::ascii($value))->lower()->squish()->toString();
    }
}
