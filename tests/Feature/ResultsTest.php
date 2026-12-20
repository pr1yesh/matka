<?php

use App\Models\Bid;
use App\Models\Game;
use App\Models\Market;
use App\Models\Payout;
use App\Models\Result;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('Admin');
    Role::findOrCreate('User');
});

function resultAdmin(): User
{
    $user = User::factory()->create();
    $user->assignRole('Admin');

    return $user;
}

function resultSetup(): array
{
    $game = Game::factory()->create(['is_active' => true]);
    $market = Market::factory()->for($game)->create(['is_active' => true]);

    return [$game, $market];
}

test('non-admin users cannot declare results', function () {
    $user = User::factory()->create();
    $user->assignRole('User');

    $this->actingAs($user)
        ->get(route('results.index'))
        ->assertForbidden();
});

test('admin can declare a result and pays winning bids', function () {
    [$game, $market] = resultSetup();

    $winner = User::factory()->create();
    $winner->assignRole('User');
    $winnerWallet = $winner->getOrCreateWallet();

    $loser = User::factory()->create();
    $loser->assignRole('User');

    $winnerBid = Bid::create([
        'user_id' => $winner->id,
        'game_id' => $game->id,
        'market_id' => $market->id,
        'selection' => '23',
        'amount' => '100.00',
        'status' => 'accepted',
        'placed_at' => now(),
    ]);

    $loserBid = Bid::create([
        'user_id' => $loser->id,
        'game_id' => $game->id,
        'market_id' => $market->id,
        'selection' => '45',
        'amount' => '50.00',
        'status' => 'accepted',
        'placed_at' => now(),
    ]);

    Livewire::actingAs(resultAdmin())
        ->test('results.index')
        ->set('gameId', $game->id)
        ->set('marketId', $market->id)
        ->set('winningSelection', '23')
        ->set('payoutMultiplier', '9')
        ->call('declareResult')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('results', [
        'game_id' => $game->id,
        'market_id' => $market->id,
        'winning_selection' => '23',
        'settled' => true,
    ]);

    $this->assertDatabaseHas('bids', [
        'id' => $winnerBid->id,
        'status' => 'won',
    ]);

    $this->assertDatabaseHas('bids', [
        'id' => $loserBid->id,
        'status' => 'lost',
    ]);

    $this->assertDatabaseHas('payouts', [
        'bid_id' => $winnerBid->id,
        'payout_amount' => 900,
    ]);

    $this->assertDatabaseHas('wallets', [
        'id' => $winnerWallet->id,
        'balance' => 900,
    ]);
});

test('a settled result cannot be declared again', function () {
    [$game, $market] = resultSetup();

    Result::create([
        'game_id' => $game->id,
        'market_id' => $market->id,
        'winning_selection' => '10',
        'payout_multiplier' => '9.00',
        'settled' => true,
        'declared_by' => resultAdmin()->id,
        'declared_at' => now(),
    ]);

    Livewire::actingAs(resultAdmin())
        ->test('results.index')
        ->set('gameId', $game->id)
        ->set('marketId', $market->id)
        ->set('winningSelection', '11')
        ->set('payoutMultiplier', '9')
        ->call('declareResult')
        ->assertHasErrors(['winningSelection']);

    $this->assertDatabaseCount('payouts', 0);
});

test('payout records are unique per bid', function () {
    [$game, $market] = resultSetup();
    $result = Result::factory()->create([
        'game_id' => $game->id,
        'market_id' => $market->id,
        'settled' => false,
    ]);

    $bid = Bid::factory()->create([
        'game_id' => $game->id,
        'market_id' => $market->id,
        'selection' => $result->winning_selection,
        'status' => 'accepted',
    ]);

    Payout::create([
        'result_id' => $result->id,
        'bid_id' => $bid->id,
        'user_id' => $bid->user_id,
        'bid_amount' => $bid->amount,
        'payout_amount' => (float) $bid->amount * 9,
    ]);

    $this->assertDatabaseCount('payouts', 1);
});
