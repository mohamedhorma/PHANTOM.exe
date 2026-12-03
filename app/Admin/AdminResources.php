<?php

namespace App\Admin;

/**
 * The resources listed in config('engine.admin_resources'), by key.
 */
final class AdminResources
{
    /** @var array<string, resource>|null */
    private ?array $resources = null;

    /**
     * @return array<string, resource>
     */
    public function all(): array
    {
        return $this->resources ??= collect(config('engine.admin_resources'))
            ->map(fn (string $class) => app($class))
            ->keyBy(fn (Resource $resource) => $resource->key())
            ->all();
    }

    public function find(string $key): Resource
    {
        return $this->all()[$key] ?? abort(404);
    }

    /**
     * Title, description and icon for menus and headings.
     *
     * @return array{key: string, title: string, singular: string, description: string, icon: string, group: string}
     */
    public static function meta(Resource $resource): array
    {
        $key = $resource->key();

        return [
            'key' => $key,
            'title' => Field::ui("admin.resources.{$key}.title"),
            'singular' => Field::ui("admin.resources.{$key}.singular"),
            'description' => Field::ui("admin.resources.{$key}.description"),
            'icon' => $resource->icon,
            'group' => $resource->group,
        ];
    }
}
