<?php

namespace Database\Factories;

use App\Enums\PublicationStatus;
use App\Models\Article;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->sentence(4);

        return [
            'slug' => Str::slug($title),
            'title' => ['fr' => $title, 'en' => $title],
            'excerpt' => ['fr' => fake()->sentence(), 'en' => fake()->sentence()],
            'status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
        ];
    }
}
