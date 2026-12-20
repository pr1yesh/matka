<?php

namespace Database\Factories;

use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WalletTransaction>
 */
class WalletTransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $wallet = Wallet::factory()->create();

        return [
            'wallet_id' => $wallet->id,
            'user_id' => $wallet->user_id,
            'type' => fake()->randomElement(['deposit', 'withdrawal', 'credit', 'debit']),
            'amount' => fake()->randomFloat(2, 10, 1000),
            'status' => 'pending',
            'reference' => Str::upper(Str::random(12)),
            'description' => 'Test wallet transaction',
        ];
    }
}
