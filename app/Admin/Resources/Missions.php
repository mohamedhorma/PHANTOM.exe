<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Enums\Difficulty;
use App\Enums\MediaType;
use App\Enums\MissionType;
use App\Models\Article;
use App\Models\Category;
use App\Models\Mission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Missions (the competition's challenges). The config form follows the
 * mission type; types without a schema are edited as JSON.
 *
 * @extends resource<Mission>
 */
class Missions extends Resource
{
    public string $group = 'missions';

    public string $icon = 'target';

    protected array $sortable = ['title' => 'slug', 'xp_reward' => 'xp_reward', 'sort' => 'sort', 'updated_at' => 'updated_at'];

    protected array $searchable = ['slug', 'title', 'description'];

    protected array $defaultSort = ['sort', 'asc'];

    public function key(): string
    {
        return 'missions';
    }

    public function model(): string
    {
        return Mission::class;
    }

    public function fields(?Model $record): array
    {
        return [
            Field::text('title')->translatable()->required(),
            Field::slug()->half(),
            Field::relation('category_id', Category::class)->half(),
            Field::select('type', self::enumOptions(MissionType::cases(), 'missions.types'))->required()->default('quiz')->half(),
            Field::select('difficulty', self::enumOptions(Difficulty::cases(), 'missions.difficulty'))->required()->default('easy')->half(),
            Field::number('xp_reward')->between(0, 100000)->default(0)->half(),
            Field::number('time_limit_seconds')->between(10, 86400)->hint('admin.hints.time_limit')->half(),
            Field::textarea('description')->translatable(),
            Field::textarea('instructions')->translatable(),
            Field::variant('config', 'type', $this->configSchemas()),
            Field::relation('dependencies', Mission::class, many: true, query: fn (Builder $q) => $q->orderBy('sort')->when($record, fn (Builder $q) => $q->whereKeyNot($record->getKey())))
                ->hint('admin.hints.dependencies'),
            Field::number('sort')->default(0)->half(),
            ...self::publishing(),
        ];
    }

    /**
     * Config forms by mission type (see the evaluators for each format).
     *
     * @return array<string, list<Field>>
     */
    private function configSchemas(): array
    {
        $passPercent = Field::number('pass_percent')->between(0, 100)->half();

        return [
            'quiz' => [
                (clone $passPercent)->default(70),
                Field::checkbox('show_corrections')->half(),
                Field::repeater('questions', [
                    Field::text('id')->required()->rules(['alpha_dash:ascii', 'max:40'])->half(),
                    Field::list('answer')->required()->hint('admin.hints.quiz_answer')->half(),
                    Field::textarea('prompt')->translatable()->required(),
                    Field::repeater('options', [
                        Field::text('id')->required()->rules(['alpha_dash:ascii', 'max:40'])->half(),
                        Field::text('label')->translatable()->required()->half(),
                    ])->required(),
                ])->required(),
            ],
            'puzzle' => [
                Field::list('answers')->required()->hint('admin.hints.answers'),
                Field::checkbox('strict')->hint('admin.hints.strict'),
                Field::text('hint')->translatable(),
            ],
            'upload' => [
                Field::multiselect('types', collect(MediaType::cases())->mapWithKeys(fn (MediaType $t) => [$t->value => "admin.media.types.{$t->value}"])->all())->required(),
            ],
            'reading' => [
                Field::select('article', fn () => Article::query()->orderBy('slug')->get()->map(fn (Article $a) => ['value' => $a->slug, 'label' => self::label($a)])->all())
                    ->hint('admin.hints.article'),
            ],
            'external' => [
                Field::text('url')->required()->rules(['url:http,https']),
                $passPercent,
            ],
            'exploration' => [$passPercent],
            'interactive' => [$passPercent],
        ];
    }

    public function columns(): array
    {
        return ['title' => 'title', 'type' => 'badge', 'difficulty' => 'text', 'xp_reward' => 'number', 'status' => 'status', 'sort' => 'number'];
    }

    public function row(Model $record): array
    {
        return [
            'title' => self::label($record),
            'subtitle' => $record->slug,
            'type' => Field::ui("missions.types.{$record->type->value}"),
            'difficulty' => Field::ui("missions.difficulty.{$record->difficulty->value}"),
            'xp_reward' => $record->xp_reward,
            'status' => $record->status->value,
            'sort' => $record->sort,
        ];
    }

    public function filters(): array
    {
        return [
            'status' => $this->statusFilter(),
            'type' => [
                'label' => 'admin.fields.type',
                'options' => self::enumOptions(MissionType::cases(), 'missions.types'),
                'apply' => fn (Builder $q, string $type) => $q->where('type', $type),
            ],
        ];
    }

    public function publicUrl(Model $record): ?string
    {
        return $record->isPublished() ? route('missions.show', $record, false) : null;
    }

    protected function check(array $input, Model $record): array
    {
        $errors = [];

        if (($input['type'] ?? null) === 'quiz') {
            foreach ($input['config']['questions'] ?? [] as $i => $question) {
                $options = collect($question['options'] ?? [])->pluck('id')->filter();
                if ($options->duplicates()->isNotEmpty()) {
                    $errors["config.questions.{$i}.options"] = Field::ui('admin.errors.duplicate_ids');
                }
                if (collect($question['answer'] ?? [])->diff($options)->isNotEmpty()) {
                    $errors["config.questions.{$i}.answer"] = Field::ui('admin.errors.unknown_option');
                }
            }
            if (collect($input['config']['questions'] ?? [])->pluck('id')->duplicates()->isNotEmpty()) {
                $errors['config.questions'] = Field::ui('admin.errors.duplicate_ids');
            }
        }

        // A dependency cycle would lock every mission in it forever.
        if ($record->exists && $this->createsCycle($record, collect($input['dependencies'] ?? [])->map(fn ($id) => (int) $id)->all())) {
            $errors['dependencies'] = Field::ui('admin.errors.cycle');
        }

        return $errors;
    }

    /**
     * Whether $record is reachable from one of the chosen dependencies.
     *
     * @param  list<int>  $dependencies
     */
    private function createsCycle(Mission $record, array $dependencies): bool
    {
        $edges = DB::table('mission_dependencies')->get()->groupBy('mission_id')->map(fn ($rows) => $rows->pluck('depends_on_id')->all());
        $stack = $dependencies;
        $seen = [];

        while ($stack !== []) {
            $id = array_pop($stack);
            if ($id === $record->id) {
                return true;
            }
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            array_push($stack, ...($edges[$id] ?? []));
        }

        return false;
    }

    /**
     * @param  list<\BackedEnum>  $cases
     * @return array<string, string>
     */
    private static function enumOptions(array $cases, string $prefix): array
    {
        return collect($cases)->mapWithKeys(fn (\BackedEnum $case) => [$case->value => "{$prefix}.{$case->value}"])->all();
    }
}
