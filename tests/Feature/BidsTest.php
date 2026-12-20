<?php

use App\Models\Bid;
use App\Models\Game;
use App\Models\Market;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('Admin');
    Role::findOrCreate('User');
});

function bidUser(): User
{
    $user = User::factory()->create();
    $user->assignRole('User');

    return $user;
}

function bidAdmin(): User
{
    $user = User::factory()->create();
    $user->assignRole('Admin');

    return $user;
}

function activeBidSetup(): array
{
    $game = Game::factory()->create(['is_active' => true]);
    $market = Market::factory()->for($game)->create([
        'is_active' => true,
        'closing_time' => '23:59:59',
    ]);

    return [$game, $market];
}

test('guests cannot place bids', function () {
    $this->get(route('bids.place'))->assertRedirect(route('login'));
});

test('users can place bids and wallet balance is debited', function () {
    [$game, $market] = activeBidSetup();
    $user = bidUser();
    $user->getOrCreateWallet()->credit('500.00');

    Livewire::actingAs($user)
        ->test('bids.place')
        ->set('gameId', $game->id)
        ->set('marketId', $market->id)
        ->set('selection', '23')
        ->set('amount', '75')
        ->call('placeBid')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('bids', [
        'user_id' => $user->id,
        'game_id' => $game->id,
        'market_id' => $market->id,
        'selection' => '23',
        'amount' => 75,
        'status' => 'accepted',
    ]);

    $this->assertDatabaseHas('wallets', [
        'user_id' => $user->id,
        'balance' => 425,
    ]);
});

test('bids cannot be placed with insufficient balance', function () {
    [$game, $market] = activeBidSetup();
    $user = bidUser();

    Livewire::actingAs($user)
        ->test('bids.place')
        ->set('gameId', $game->id)
        ->set('marketId', $market->id)
        ->set('selection', '45')
        ->set('amount', '100')
        ->call('placeBid')
        ->assertHasErrors();

    $this->assertDatabaseCount('bids', 0);
});

test('users can cancel and receive a refund before market closing', function () {
    [$game, $market] = activeBidSetup();
    $user = bidUser();
    $wallet = $user->getOrCreateWallet();
    $wallet->credit('300.00');
    $transaction = $wallet->debit('50.00', 'debit', 'Test bid');

    $bid = Bid::create([
        'user_id' => $user->id,
        'game_id' => $game->id,
        'market_id' => $market->id,
        'selection' => '67',
        'amount' => '50.00',
        'status' => 'accepted',
        'wallet_transaction_id' => $transaction->id,
        'placed_at' => now(),
    ]);

    Livewire::actingAs($user)
        ->test('bids.place')
        ->call('cancel', $bid);

    $this->assertDatabaseHas('bids', [
        'id' => $bid->id,
        'status' => 'refunded',
    ]);

    $this->assertDatabaseHas('wallets', [
        'user_id' => $user->id,
        'balance' => 300,
    ]);
});

test('non-admin users cannot view bid administration', function () {
    $user = bidUser();

    $this->actingAs($user)
        ->get(route('bids.index'))
        ->assertForbidden();
});

test('admins can mark accepted bids as won or lost', function () {
    $bid = Bid::factory()->create(['status' => 'accepted']);

    Livewire::actingAs(bidAdmin())
        ->test('bids.index')
        ->call('markStatus', $bid, 'won');

    $this->assertDatabaseHas('bids', [
        'id' => $bid->id,
        'status' => 'won',
    ]);
});
