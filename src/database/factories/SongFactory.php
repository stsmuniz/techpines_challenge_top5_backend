<?php

namespace Database\Factories;

use App\Enums\SongStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

class SongFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => $this->faker->words(3, true),
            'youtube_id' => $this->faker->unique()->regexify('[A-Za-z0-9]{11}'),
            'play_count' => $this->faker->numberBetween(100, 10000),
        ];
    }

    public function approved(): static
    {
        return $this->state([
            'status' => SongStatus::APPROVED,
        ]);
    }

    public function pending(): static
    {
        return $this->state([
            'status' => SongStatus::PENDING,
        ]);
    }

    public function rejected(): static
    {
        return $this->state([
            'status' => SongStatus::REJECTED,
        ]);
    }
    public function withPlayCount(int $count): static
    {
        return $this->state([
            'play_count' => $count,
        ]);
    }
}
