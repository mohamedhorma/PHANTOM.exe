<?php

namespace Database\Factories;

use App\Enums\PublicationStatus;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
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
