<?php

use App\Models\Game;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('Admin');
    Role::findOrCreate('User');
});

function adminUser(): User
{
    $user = User::factory()->create();
    $user->assignRole('Admin');

    return $user;
}

test('guests cannot view games', function () {
    $this->get(route('games.index'))->assertRedirect(route('login'));
});

test('non-admin users receive forbidden games page', function () {
    $user = User::factory()->create();
    $user->assignRole('User');

    $this->actingAs($user)
        ->get(route('games.index'))
        ->assertForbidden();
});

test('admins can create a game', function () {
    Livewire::actingAs(adminUser())
        ->test('games.index')
        ->set('name', 'Mumbai Main')
        ->set('openingTime', '10:30')
        ->set('closingTime', '22:30')
        ->set('isActive', true)
        ->set('sortOrder', 5)
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('games', [
        'name' => 'Mumbai Main',
        'slug' => 'mumbai-main',
        'is_active' => true,
    ]);
});

test('admins can update and toggle games', function () {
    $game = Game::factory()->create();

    Livewire::actingAs(adminUser())
        ->test('games.index')
        ->call('edit', $game)
        ->set('name', 'Updated Game')
        ->call('save')
        ->assertHasNoErrors()
        ->call('toggle', $game);

    $this->assertDatabaseHas('games', [
        'id' => $game->id,
        'name' => 'Updated Game',
        'is_active' => false,
    ]);
});

test('admins can delete games', function () {
    $game = Game::factory()->create();

    Livewire::actingAs(adminUser())
        ->test('games.index')
        ->call('delete', $game);

    $this->assertDatabaseMissing('games', ['id' => $game->id]);
});
