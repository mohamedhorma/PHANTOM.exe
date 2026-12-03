<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Badge;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Achievements. @extends Resource<Badge> */
class Badges extends Resource
{
    public string $group = 'missions';

    public string $icon = 'award';

    protected array $sortable = ['title' => 'slug', 'holders' => 'users_count', 'updated_at' => 'updated_at'];

    protected array $searchable = ['slug', 'name'];

    public function key(): string
    {
        return 'badges';
    }

    public function model(): string
    {
        return Badge::class;
    }

    public function query(): Builder
    {
        return parent::query()->withCount('users');
    }

    public function fields(?Model $record): array
    {
        return [
            Field::text('name')->translatable()->required(),
            Field::slug('slug', 'name')->half(),
            Field::icon('icon')->half(),
            Field::textarea('description')->translatable(),
            Field::group('criteria', [
                Field::select('type', [
                    'xp' => 'admin.criteria.xp',
                    'missions_completed' => 'admin.criteria.missions_completed',
                    'mission' => 'admin.criteria.mission',
                    'story' => 'admin.criteria.story',
                ])->required()->half(),
                Field::number('min')->between(1, null)->hint('admin.hints.criteria_min')->half(),
                Field::text('slug')->hint('admin.hints.criteria_slug'),
            ])->required(),
        ];
    }

    public function columns(): array
    {
        return ['title' => 'title', 'criteria' => 'text', 'holders' => 'number'];
    }

    public function row(Model $record): array
    {
        $criteria = $record->criteria ?? [];

        return [
            'title' => self::label($record),
            'subtitle' => $record->slug,
            'criteria' => Field::ui('admin.criteria.'.($criteria['type'] ?? 'xp')).' · '.($criteria['min'] ?? $criteria['slug'] ?? ''),
            'holders' => $record->users_count,
        ];
    }

    protected function check(array $input, Model $record): array
    {
        $criteria = $input['criteria'] ?? [];
        $needs = in_array($criteria['type'] ?? null, ['xp', 'missions_completed'], true) ? 'min' : 'slug';

        return filled($criteria[$needs] ?? null) ? [] : ["criteria.{$needs}" => __('validation.required', ['attribute' => Field::ui("admin.fields.{$needs}")])];
    }
}
