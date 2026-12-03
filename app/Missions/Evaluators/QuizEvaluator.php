<?php

namespace App\Missions\Evaluators;

use App\Missions\Contracts\Evaluator;
use App\Missions\Evaluation;
use App\Models\Mission;
use App\Models\User;
use Illuminate\Support\Facades\Validator;

/**
 * Multiple-choice quiz.
 *
 * config: {
 *   "pass_percent": 70,
 *   "show_corrections": false,
 *   "questions": [
 *     {"id": "q1", "prompt": {"fr": "..."}, "options": [{"id": "a", "label": {"fr": "..."}}], "answer": "a"},
 *     {"id": "q2", ..., "answer": ["a", "c"]}   // several correct options: all must be chosen
 *   ]
 * }
 * input: {"answers": {"q1": "a", "q2": ["a", "c"]}}
 */
class QuizEvaluator implements Evaluator
{
    public function evaluate(Mission $mission, array $input, User $user): Evaluation
    {
        $answers = Validator::make($input, [
            'answers' => ['required', 'array'],
            'answers.*' => ['nullable'],
        ])->validate()['answers'];

        $questions = collect($mission->setting('questions', []));
        $results = $questions->mapWithKeys(function (array $question) use ($answers) {
            $expected = collect((array) ($question['answer'] ?? []))->map(fn ($v) => (string) $v)->sort()->values();
            $given = collect((array) ($answers[$question['id']] ?? []))->map(fn ($v) => (string) $v)->unique()->sort()->values();

            return [$question['id'] => $expected->isNotEmpty() && $expected->all() === $given->all()];
        });

        $score = $questions->isEmpty() ? 0 : (int) round($results->filter()->count() / $questions->count() * 100);
        $passed = $questions->isNotEmpty() && $score >= (int) $mission->setting('pass_percent', 100);

        $feedback = ['correct' => $results->filter()->count(), 'total' => $questions->count()];
        if ($mission->setting('show_corrections', false)) {
            $feedback['questions'] = $results->all();
        }

        return new Evaluation($passed, $score, $feedback, ['answers' => $answers]);
    }

    public function publicConfig(Mission $mission): array
    {
        return [
            'pass_percent' => (int) $mission->setting('pass_percent', 100),
            'multiple' => collect($mission->setting('questions', []))
                ->mapWithKeys(fn (array $q) => [$q['id'] => count((array) ($q['answer'] ?? [])) > 1])
                ->all(),
            'questions' => collect($mission->setting('questions', []))
                ->map(fn (array $q) => collect($q)->except(AcknowledgeEvaluator::SECRET_KEYS)->all())
                ->values()
                ->all(),
        ];
    }
}
