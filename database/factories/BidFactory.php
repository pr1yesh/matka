<?php

namespace Database\Factories;

use App\Models\Bid;
use App\Models\Game;
use App\Models\Market;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bid>
 */
class BidFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $game = Game::factory()->create();
        $market = Market::factory()->for($game)->create();

        return [
            'user_id' => User::factory(),
            'game_id' => $game->id,
            'market_id' => $market->id,
            'selection' => fake()->numberBetween(0, 99),
            'amount' => fake()->randomFloat(2, 10, 1000),
            'status' => 'accepted',
            'placed_at' => now(),
        ];
    }
}
