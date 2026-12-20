<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\Market;
use App\Models\Result;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Result>
 */
class ResultFactory extends Factory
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
            'game_id' => $game->id,
            'market_id' => $market->id,
            'winning_selection' => fake()->numberBetween(0, 99),
            'payout_multiplier' => '9.00',
            'settled' => false,
            'declared_by' => User::factory(),
            'declared_at' => now(),
        ];
    }
}
