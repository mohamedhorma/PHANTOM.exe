<?php

namespace Database\Factories;

use App\Enums\Difficulty;
use App\Enums\MissionType;
use App\Enums\PublicationStatus;
use App\Models\Mission;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Mission>
 */
class MissionFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return [
            'slug' => Str::slug($title),
            'title' => ['fr' => $title, 'en' => $title],
            'description' => ['fr' => fake()->sentence(), 'en' => fake()->sentence()],
            'type' => MissionType::Reading,
            'difficulty' => Difficulty::Easy,
            'xp_reward' => 50,
            'status' => PublicationStatus::Published,
            'published_at' => now()->subMinute(),
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => PublicationStatus::Draft, 'published_at' => null]);
    }

    /**
     * Two questions: q1 has answer "b", q2 needs both "a" and "c".
     */
    public function quiz(int $passPercent = 100): static
    {
        return $this->state([
            'type' => MissionType::Quiz,
            'config' => [
                'pass_percent' => $passPercent,
                'questions' => [
                    ['id' => 'q1', 'prompt' => ['en' => 'Q1'], 'options' => [['id' => 'a', 'label' => ['en' => 'A']], ['id' => 'b', 'label' => ['en' => 'B']]], 'answer' => 'b'],
                    ['id' => 'q2', 'prompt' => ['en' => 'Q2'], 'options' => [['id' => 'a', 'label' => ['en' => 'A']], ['id' => 'b', 'label' => ['en' => 'B']], ['id' => 'c', 'label' => ['en' => 'C']]], 'answer' => ['a', 'c']],
                ],
            ],
        ]);
    }

    /**
     * @param  list<string>  $answers
     */
    public function puzzle(array $answers = ['Écran bleu']): static
    {
        return $this->state(['type' => MissionType::Puzzle, 'config' => ['answers' => $answers, 'hint' => ['en' => 'A hint']]]);
    }

    public function timed(int $seconds): static
    {
        return $this->state(['time_limit_seconds' => $seconds]);
    }
}
