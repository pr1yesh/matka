<?php

namespace Database\Seeders;

use App\Models\Game;
use Illuminate\Database\Seeder;

class GameSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            ['name' => 'Main Bazaar', 'slug' => 'main-bazaar', 'opening_time' => '09:30', 'closing_time' => '21:30', 'sort_order' => 1],
            ['name' => 'Kalyan', 'slug' => 'kalyan', 'opening_time' => '11:00', 'closing_time' => '13:00', 'sort_order' => 2],
            ['name' => 'Milan Day', 'slug' => 'milan-day', 'opening_time' => '15:00', 'closing_time' => '17:00', 'sort_order' => 3],
        ] as $game) {
            Game::updateOrCreate(['slug' => $game['slug']], [
                ...$game,
                'is_active' => true,
            ]);
        }
    }
}
