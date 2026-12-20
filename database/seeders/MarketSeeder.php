<?php

namespace Database\Seeders;

use App\Models\Game;
use App\Models\Market;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MarketSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (Game::all() as $game) {
            foreach ([
                ['name' => 'Open', 'sort_order' => 1],
                ['name' => 'Close', 'sort_order' => 2],
                ['name' => 'Jodi', 'sort_order' => 3],
            ] as $market) {
                Market::updateOrCreate([
                    'game_id' => $game->id,
                    'slug' => Str::slug($market['name']),
                ], [
                    'name' => $market['name'],
                    'opening_time' => $game->opening_time,
                    'closing_time' => $game->closing_time,
                    'result_time' => $game->closing_time,
                    'is_active' => true,
                    'sort_order' => $market['sort_order'],
                ]);
            }
        }
    }
}
