<?php

namespace Database\Factories;

use App\Models\Anime;
use Illuminate\Database\Eloquent\Factories\Factory;

class AnimeFactory extends Factory
{
    protected $model = Anime::class;

    public function definition(): array
    {
        return [
            'mal_id' => fake()->unique()->numberBetween(1, 100000),
            'title' => fake()->sentence(3),
            'title_english' => null,
            'image_url' => fake()->imageUrl(),
            'total_episodes' => fake()->numberBetween(12, 26),
            'current_episode' => 0,
            'status' => Anime::STATUS_WATCHING,
            'synopsis' => fake()->paragraph(),
            'score' => fake()->randomFloat(2, 5, 9.9),
        ];
    }
}
