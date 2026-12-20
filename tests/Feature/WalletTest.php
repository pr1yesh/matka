<?php

use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('Admin');
    Role::findOrCreate('User');
});

function walletAdminUser(): User
{
    $user = User::factory()->create();
    $user->assignRole('Admin');

    return $user;
}

function walletUser(): User
{
    $user = User::factory()->create();
    $user->assignRole('User');

    return $user;
}

test('guests cannot view the wallet', function () {
    $this->get(route('wallet.index'))->assertRedirect(route('login'));
});

test('users can view their wallet and a wallet is created automatically', function () {
    $user = walletUser();

    $this->actingAs($user)
        ->get(route('wallet.index'))
        ->assertOk();

    $this->assertDatabaseHas('wallets', [
        'user_id' => $user->id,
        'balance' => 0,
    ]);
});

test('users can request deposits and withdrawals', function () {
    $user = walletUser();
    $wallet = $user->getOrCreateWallet();
    $wallet->credit('500.00');

    Livewire::actingAs($user)
        ->test('wallet.index')
        ->set('amount', '100')
        ->set('description', 'UPI deposit')
        ->call('requestDeposit')
        ->assertHasNoErrors();

    Livewire::actingAs($user)
        ->test('wallet.index')
        ->set('amount', '50')
        ->set('description', 'UPI withdrawal')
        ->call('requestWithdrawal')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('wallet_transactions', [
        'user_id' => $user->id,
        'type' => 'deposit',
        'amount' => 100,
        'status' => 'pending',
    ]);

    $this->assertDatabaseHas('wallet_transactions', [
        'user_id' => $user->id,
        'type' => 'withdrawal',
        'amount' => 50,
        'status' => 'pending',
    ]);
});

test('withdrawal requests cannot exceed the available balance', function () {
    $user = walletUser();

    Livewire::actingAs($user)
        ->test('wallet.index')
        ->set('amount', '100')
        ->call('requestWithdrawal')
        ->assertHasErrors(['amount']);

    $this->assertDatabaseCount('wallet_transactions', 0);
});

test('admin can approve a deposit', function () {
    $user = walletUser();
    $wallet = $user->getOrCreateWallet();
    $transaction = $wallet->transactions()->create([
        'user_id' => $user->id,
        'type' => 'deposit',
        'amount' => '125.50',
        'status' => 'pending',
        'reference' => 'DEP-TEST-1',
    ]);

    Livewire::actingAs(walletAdminUser())
        ->test('wallet.transactions')
        ->call('approve', $transaction);

    $this->assertDatabaseHas('wallets', [
        'id' => $wallet->id,
        'balance' => 125.5,
    ]);

    $this->assertDatabaseHas('wallet_transactions', [
        'id' => $transaction->id,
        'status' => 'completed',
        'balance_before' => 0,
        'balance_after' => 125.5,
    ]);
});

test('admin can reject a withdrawal', function () {
    $user = walletUser();
    $wallet = $user->getOrCreateWallet();
    $transaction = $wallet->transactions()->create([
        'user_id' => $user->id,
        'type' => 'withdrawal',
        'amount' => '75.00',
        'status' => 'pending',
        'reference' => 'WDR-TEST-1',
    ]);

    Livewire::actingAs(walletAdminUser())
        ->test('wallet.transactions')
        ->call('reject', $transaction);

    $this->assertDatabaseHas('wallet_transactions', [
        'id' => $transaction->id,
        'status' => 'rejected',
    ]);

    $this->assertDatabaseHas('wallets', [
        'id' => $wallet->id,
        'balance' => 0,
    ]);
});

test('admin can approve a withdrawal and decrease balance', function () {
    $user = walletUser();
    $wallet = $user->getOrCreateWallet();
    $wallet->credit('200.00');

    $transaction = $wallet->transactions()->create([
        'user_id' => $user->id,
        'type' => 'withdrawal',
        'amount' => '50.00',
        'status' => 'pending',
        'reference' => 'WDR-TEST-2',
    ]);

    Livewire::actingAs(walletAdminUser())
        ->test('wallet.transactions')
        ->call('approve', $transaction);

    $this->assertDatabaseHas('wallets', [
        'id' => $wallet->id,
        'balance' => 150,
    ]);

    $this->assertDatabaseHas('wallet_transactions', [
        'id' => $transaction->id,
        'status' => 'completed',
        'balance_after' => 150,
    ]);
});
