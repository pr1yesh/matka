<?php

use App\Models\Game;
use App\Models\Market;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('Admin');
    Role::findOrCreate('User');
});

function marketAdminUser(): User
{
    $user = User::factory()->create();
    $user->assignRole('Admin');

    return $user;
}

test('guests cannot view markets', function () {
    $this->get(route('markets.index'))->assertRedirect(route('login'));
});

test('non-admin users receive forbidden markets page', function () {
    $user = User::factory()->create();
    $user->assignRole('User');

    $this->actingAs($user)
        ->get(route('markets.index'))
        ->assertForbidden();
});

test('admins can create a market', function () {
    $game = Game::factory()->create();

    Livewire::actingAs(marketAdminUser())
        ->test('markets.index')
        ->set('gameId', $game->id)
        ->set('name', 'Open')
        ->set('openingTime', '10:30')
        ->set('closingTime', '22:30')
        ->set('resultTime', '23:00')
        ->set('isActive', true)
        ->set('sortOrder', 5)
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('markets', [
        'game_id' => $game->id,
        'name' => 'Open',
        'slug' => 'open',
        'is_active' => true,
    ]);
});

test('admins can update and toggle markets', function () {
    $market = Market::factory()->create();

    Livewire::actingAs(marketAdminUser())
        ->test('markets.index')
        ->call('edit', $market)
        ->set('name', 'Updated Market')
        ->call('save')
        ->assertHasNoErrors()
        ->call('toggle', $market);

    $this->assertDatabaseHas('markets', [
        'id' => $market->id,
        'name' => 'Updated Market',
        'is_active' => false,
    ]);
});

test('markets are deleted with their game', function () {
    $game = Game::factory()->create();
    $market = Market::factory()->for($game)->create();

    $game->delete();

    $this->assertDatabaseMissing('markets', ['id' => $market->id]);
});

test('admins can delete markets', function () {
    $market = Market::factory()->create();

    Livewire::actingAs(marketAdminUser())
        ->test('markets.index')
        ->call('delete', $market);

    $this->assertDatabaseMissing('markets', ['id' => $market->id]);
});
