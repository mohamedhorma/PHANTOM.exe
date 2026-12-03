<?php

namespace App\Admin;

/**
 * Form schema of each content block type (see App\Services\ContentRenderer
 * for how they are displayed). Adding a block type means adding its
 * fields here and its component in components/content/content-blocks.tsx.
 */
final class Blocks
{
    /**
     * @return array<string, list<Field>>
     */
    public static function schemas(): array
    {
        $caption = Field::text('caption')->translatable();

        return [
            'rich_text' => [Field::html('html')->translatable()->required()],
            'callout' => [
                Field::select('tone', ['info' => 'admin.tones.info', 'tip' => 'admin.tones.tip', 'success' => 'admin.tones.success', 'warning' => 'admin.tones.warning'])->default('info')->half(),
                Field::text('title')->translatable()->half(),
                Field::textarea('text')->translatable()->required(),
            ],
            'quote' => [Field::textarea('text')->translatable()->required(), Field::text('author')],
            'image' => [Field::media('media_id', ['image', 'svg'])->required(), $caption],
            'video' => [Field::media('media_id', ['video'])->required(), $caption],
            'audio' => [Field::media('media_id', ['audio'])->required(), $caption],
            'stats' => [Field::repeater('items', [
                Field::text('label')->translatable()->required()->half(),
                Field::text('value')->required()->half(),
                Field::text('hint')->translatable(),
            ])],
            'timeline' => [Field::repeater('items', [
                Field::text('date')->half(),
                Field::text('title')->translatable()->required()->half(),
                Field::textarea('text')->translatable(),
            ])],
            'chart' => [
                Field::text('title')->translatable()->half(),
                Field::text('unit')->half(),
                Field::repeater('items', [
                    Field::text('label')->translatable()->required()->half(),
                    Field::number('value')->required()->half(),
                ]),
            ],
        ];
    }

    public static function field(): Field
    {
        $types = collect(array_keys(self::schemas()))->mapWithKeys(fn (string $type) => [$type => "admin.blocks.{$type}"])->all();

        return Field::repeater('blocks', [
            Field::select('type', $types)->required(),
            Field::variant('data', 'type', self::schemas()),
        ]);
    }
}
