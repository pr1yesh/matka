<?php

use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use App\Models\AuditLog;
use App\Notifications\WalletTransactionStatusNotification;

new #[Title('Wallet transactions')] class extends Component
{
    use WithPagination;

    public string $status = 'pending';

    public function mount(): void
    {
        abort_unless(Auth::user()?->hasRole('Admin'), 403);
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function approve(WalletTransaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            $transaction = WalletTransaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($transaction->status !== 'pending') {
                return;
            }

            $wallet = Wallet::whereKey($transaction->wallet_id)->lockForUpdate()->firstOrFail();
            $before = (float) $wallet->balance;

            if ($transaction->type === 'withdrawal' && $before < (float) $transaction->amount) {
                throw new \RuntimeException('Insufficient wallet balance.');
            }

            $after = $transaction->type === 'deposit'
                ? round($before + (float) $transaction->amount, 2)
                : round($before - (float) $transaction->amount, 2);

            $wallet->update(['balance' => $after]);
            $transaction->update([
                'balance_before' => $before,
                'balance_after' => $after,
                'status' => 'completed',
                'processed_by' => Auth::id(),
                'processed_at' => now(),
            ]);

            AuditLog::record('wallet.transaction.approved', $transaction, [
                'before' => $before,
                'after' => $after,
            ]);

            $transaction->user->notify(new WalletTransactionStatusNotification($transaction));
        });
    }

    public function reject(WalletTransaction $transaction): void
    {
        if ($transaction->status !== 'pending') {
            return;
        }

        $transaction->update([
            'status' => 'rejected',
            'processed_by' => Auth::id(),
            'processed_at' => now(),
        ]);

        AuditLog::record('wallet.transaction.rejected', $transaction);

        $transaction->user->notify(new WalletTransactionStatusNotification($transaction));
    }

    public function with(): array
    {
        return [
            'transactions' => WalletTransaction::query()
                ->with(['user', 'wallet', 'processor'])
                ->when($this->status !== 'all', fn ($query) => $query->where('status', $this->status))
                ->latest()
                ->paginate(15),
        ];
    }
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">{{ __('Wallet transactions') }}</flux:heading>
            <flux:subheading>{{ __('Approve deposits and withdrawals.') }}</flux:subheading>
        </div>
        <select wire:model.live="status" class="rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-900">
            <option value="pending">{{ __('Pending') }}</option>
            <option value="completed">{{ __('Completed') }}</option>
            <option value="rejected">{{ __('Rejected') }}</option>
            <option value="all">{{ __('All') }}</option>
        </select>
    </div>

    <div class="overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
        <table class="w-full text-sm">
            <thead class="bg-neutral-50 text-left dark:bg-neutral-900">
                <tr>
                    <th class="px-4 py-3">{{ __('User') }}</th>
                    <th class="px-4 py-3">{{ __('Reference') }}</th>
                    <th class="px-4 py-3">{{ __('Type') }}</th>
                    <th class="px-4 py-3">{{ __('Amount') }}</th>
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                @forelse ($transactions as $transaction)
                    <tr wire:key="admin-transaction-{{ $transaction->id }}">
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $transaction->user->name }}</div>
                            <div class="text-xs text-neutral-500">{{ $transaction->user->email }}</div>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $transaction->reference }}</td>
                        <td class="px-4 py-3 capitalize">{{ $transaction->type }}</td>
                        <td class="px-4 py-3">₹{{ number_format((float) $transaction->amount, 2) }}</td>
                        <td class="px-4 py-3">
                            <flux:badge :color="$transaction->status === 'completed' ? 'lime' : ($transaction->status === 'rejected' ? 'red' : 'amber')">{{ ucfirst($transaction->status) }}</flux:badge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if ($transaction->status === 'pending')
                                <flux:button size="sm" variant="primary" wire:click="approve({{ $transaction->id }})">{{ __('Approve') }}</flux:button>
                                <flux:button size="sm" variant="danger" wire:click="reject({{ $transaction->id }})">{{ __('Reject') }}</flux:button>
                            @else
                                <span class="text-neutral-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-neutral-500">{{ __('No transactions found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $transactions->links() }}</div>
</div>