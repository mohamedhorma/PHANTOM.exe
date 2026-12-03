<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Character;
use App\Models\Mission;
use App\Models\Story;
use App\Models\StoryChapter;
use App\Models\StoryScene;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Story scenes: dialogue lines, choices leading to other scenes (by key)
 * and an optional mission that must be completed before choosing.
 *
 * @extends resource<StoryScene>
 */
class Scenes extends Resource
{
    public string $group = 'story';

    public string $icon = 'clapperboard';

    protected array $sortable = ['title' => 'key', 'sort' => 'sort', 'updated_at' => 'updated_at'];

    protected array $searchable = ['key', 'title'];

    protected array $defaultSort = ['sort', 'asc'];

    protected ?string $uniqueWithin = 'story_id';

    public function key(): string
    {
        return 'scenes';
    }

    public function model(): string
    {
        return StoryScene::class;
    }

    public function query(): Builder
    {
        return parent::query()->with(['story', 'chapter']);
    }

    public function fields(?Model $record): array
    {
        return [
            Field::relation('story_id', Story::class)->required()->half(),
            Field::relation('chapter_id', StoryChapter::class, fn (StoryChapter $c) => self::label($c->story).' › '.self::label($c), query: fn (Builder $q) => $q->with('story')->orderBy('story_id')->orderBy('sort'))->half(),
            Field::slug('key')->hint('admin.hints.scene_key')->half(),
            Field::text('title')->translatable()->half(),
            Field::select('transition', ['fade' => 'admin.transitions.fade', 'slide' => 'admin.transitions.slide', 'zoom' => 'admin.transitions.zoom', 'none' => 'admin.transitions.none'])->required()->default('fade')->half(),
            Field::relation('mission_id', Mission::class, query: fn (Builder $q) => $q->orderBy('sort'))->hint('admin.hints.scene_mission')->half(),
            Field::media('background_media_id', ['image', 'svg']),
            Field::repeater('lines', [
                Field::select('character', fn () => Character::query()->orderBy('slug')->get()->map(fn (Character $c) => ['value' => $c->slug, 'label' => self::label($c)])->all())
                    ->hint('admin.hints.narrator'),
                Field::textarea('text')->translatable()->required(),
            ]),
            Field::repeater('choices', [
                Field::text('id')->required()->rules(['alpha_dash:ascii', 'max:40'])->half(),
                Field::text('to')->required()->hint('admin.hints.choice_to')->half(),
                Field::text('label')->translatable()->hint('admin.hints.choice_label'),
            ]),
            Field::checkbox('is_ending')->half(),
            Field::number('sort')->default(0)->half(),
        ];
    }

    public function columns(): array
    {
        return ['title' => 'title', 'story' => 'text', 'chapter' => 'text', 'ending' => 'badge', 'sort' => 'number'];
    }

    public function row(Model $record): array
    {
        return [
            'title' => $record->translate('title') ?? $record->key,
            'subtitle' => $record->key,
            'story' => self::label($record->story),
            'chapter' => $record->chapter ? self::label($record->chapter) : null,
            'ending' => $record->is_ending ? Field::ui('admin.fields.is_ending') : null,
            'sort' => $record->sort,
        ];
    }

    public function filters(): array
    {
        return ['story' => self::storyFilter()];
    }

    /**
     * @return array{label: string, options: array<string, string>, apply: \Closure}
     */
    public static function storyFilter(): array
    {
        return [
            'label' => 'admin.fields.story_id',
            'field' => 'story_id',
            'options' => Story::query()->orderBy('sort')->get()->mapWithKeys(fn (Story $s) => [(string) $s->id => self::label($s)])->all(),
            'apply' => fn (Builder $q, string $id) => $q->where('story_id', $id),
        ];
    }

    protected function check(array $input, Model $record): array
    {
        $errors = [];
        $storyId = (int) $input['story_id'];

        if (filled($input['chapter_id'] ?? null) && StoryChapter::query()->whereKey($input['chapter_id'])->value('story_id') !== $storyId) {
            $errors['chapter_id'] = Field::ui('admin.errors.chapter_story');
        }

        $keys = StoryScene::query()->where('story_id', $storyId)->whereKeyNot($record->getKey() ?? 0)->pluck('key')->push($input['key']);
        $choices = collect($input['choices'] ?? []);

        foreach ($choices as $i => $choice) {
            if (! $keys->contains($choice['to'] ?? null)) {
                $errors["choices.{$i}.to"] = Field::ui('admin.errors.unknown_scene');
            }
        }
        if ($choices->pluck('id')->duplicates()->isNotEmpty()) {
            $errors['choices'] = Field::ui('admin.errors.duplicate_ids');
        }

        return $errors;
    }
}
