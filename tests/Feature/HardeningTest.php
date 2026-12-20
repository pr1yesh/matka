<?php

use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\WalletTransactionStatusNotification;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('User');
});

test('audit log records an action and subject', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    AuditLog::record('security.test', $user, ['source' => 'test']);

    $this->assertDatabaseHas('audit_logs', [
        'actor_id' => $user->id,
        'action' => 'security.test',
        'subject_type' => User::class,
        'subject_id' => $user->id,
    ]);
});

test('wallet status notification can be queued', function () {
    Notification::fake();

    $user = User::factory()->create();
    $wallet = $user->getOrCreateWallet();
    $transaction = $wallet->transactions()->create([
        'user_id' => $user->id,
        'type' => 'deposit',
        'amount' => '50.00',
        'status' => 'completed',
        'reference' => 'NOTIFY-TEST',
    ]);

    $user->notify(new WalletTransactionStatusNotification($transaction));

    Notification::assertSentTo($user, WalletTransactionStatusNotification::class);
});

test('bid placement has a livewire page and auth protection', function () {
    $this->get(route('bids.place'))->assertRedirect(route('login'));
});
