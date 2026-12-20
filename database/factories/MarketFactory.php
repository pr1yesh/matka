<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\Market;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Market>
 */
class MarketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->randomElement(['Open', 'Close', 'Jodi', 'Panna', 'Haruf']);

        return [
            'game_id' => Game::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'opening_time' => '10:00:00',
            'closing_time' => '22:00:00',
            'result_time' => '22:30:00',
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 100),
        ];
    }
}
