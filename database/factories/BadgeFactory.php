<?php

namespace Database\Factories;

use App\Models\Badge;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Badge>
 */
class BadgeFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'slug' => Str::slug($name),
            'name' => ['fr' => $name, 'en' => $name],
            'icon' => 'trophy',
            'criteria' => ['type' => 'missions_completed', 'min' => 1],
        ];
    }
}
