<?php

namespace Database\Factories;

use App\Models\Bid;
use App\Models\Payout;
use App\Models\Result;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payout>
 */
class PayoutFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $result = Result::factory()->create();
        $bid = Bid::factory()->create([
            'game_id' => $result->game_id,
            'market_id' => $result->market_id,
        ]);

        return [
            'result_id' => $result->id,
            'bid_id' => $bid->id,
            'user_id' => $bid->user_id,
            'bid_amount' => $bid->amount,
            'payout_amount' => (float) $bid->amount * 9,
        ];
    }
}
