<?php

namespace App\Missions\Evaluators;

use App\Enums\MediaType;
use App\Missions\Contracts\Evaluator;
use App\Missions\Evaluation;
use App\Models\Mission;
use App\Models\User;
use App\Services\MediaLibrary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

/**
 * The player hands in a file. config: {"types": ["image", "document"]}.
 * Files go to the private disk: they are only reachable through the app.
 */
class UploadEvaluator implements Evaluator
{
    public function __construct(private readonly MediaLibrary $media) {}

    public function evaluate(Mission $mission, array $input, User $user): Evaluation
    {
        $file = Validator::make($input, ['file' => ['required', 'file']])->validate()['file'];
        assert($file instanceof UploadedFile);

        $types = collect($mission->setting('types', ['image', 'document']))
            ->map(fn (string $type) => MediaType::tryFrom($type))
            ->filter()
            ->values()
            ->all();

        $media = $this->media->store($file, $user, $types, 'local');

        return new Evaluation(true, null, [], ['media_id' => $media->id]);
    }

    public function publicConfig(Mission $mission): array
    {
        $types = $mission->setting('types', ['image', 'document']);

        return [
            'types' => $types,
            'accept' => collect($types)->flatMap(fn (string $type) => config("engine.media.types.{$type}.mimes", []))->values()->all(),
            'max_kb' => collect($types)->map(fn (string $type) => config("engine.media.types.{$type}.max_kb", 0))->max(),
        ];
    }
}
