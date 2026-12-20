<?php

use App\Models\WalletTransaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Wallet')] class extends Component
{
    use WithPagination;

    public string $amount = '';
    public string $description = '';

    public function requestDeposit(): void
    {
        $validated = $this->validate([
            'amount' => ['required', 'numeric', 'min:1', 'decimal:0,2'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $wallet = Auth::user()->getOrCreateWallet();
        $wallet->transactions()->create([
            'user_id' => Auth::id(),
            'type' => 'deposit',
            'amount' => $validated['amount'],
            'status' => 'pending',
            'reference' => 'DEP-'.Str::upper(Str::random(10)),
            'description' => $validated['description'] ?: 'Wallet deposit request',
        ]);

        $this->reset(['amount', 'description']);
    }

    public function requestWithdrawal(): void
    {
        $validated = $this->validate([
            'amount' => ['required', 'numeric', 'min:1', 'decimal:0,2'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $wallet = Auth::user()->getOrCreateWallet();

        if ((float) $wallet->balance < (float) $validated['amount']) {
            $this->addError('amount', 'Insufficient wallet balance.');
            return;
        }

        $wallet->transactions()->create([
            'user_id' => Auth::id(),
            'type' => 'withdrawal',
            'amount' => $validated['amount'],
            'status' => 'pending',
            'reference' => 'WDR-'.Str::upper(Str::random(10)),
            'description' => $validated['description'] ?: 'Wallet withdrawal request',
        ]);

        $this->reset(['amount', 'description']);
    }

    public function with(): array
    {
        $wallet = Auth::user()->getOrCreateWallet();

        return [
            'wallet' => $wallet,
            'transactions' => $wallet->transactions()->latest()->paginate(10),
        ];
    }
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">
    <div>
        <flux:heading size="xl">{{ __('Wallet') }}</flux:heading>
        <flux:subheading>{{ __('Deposit funds or request a withdrawal.') }}</flux:subheading>
    </div>

    <div class="grid gap-4 md:grid-cols-3">
        <div class="rounded-xl border border-neutral-200 p-5 dark:border-neutral-700">
            <flux:subheading>{{ __('Available balance') }}</flux:subheading>
            <div class="mt-2 text-3xl font-semibold">₹{{ number_format((float) $wallet->balance, 2) }}</div>
        </div>

        <form wire:submit="requestDeposit" class="grid content-start gap-3 rounded-xl border border-neutral-200 p-5 dark:border-neutral-700">
            <flux:heading>{{ __('Request deposit') }}</flux:heading>
            <flux:input wire:model="amount" :label="__('Amount')" type="number" min="1" step="0.01" required />
            <flux:input wire:model="description" :label="__('Note')" placeholder="UPI / bank reference" />
            <flux:button variant="primary" type="submit">{{ __('Submit deposit') }}</flux:button>
        </form>

        <form wire:submit="requestWithdrawal" class="grid content-start gap-3 rounded-xl border border-neutral-200 p-5 dark:border-neutral-700">
            <flux:heading>{{ __('Request withdrawal') }}</flux:heading>
            <flux:input wire:model="amount" :label="__('Amount')" type="number" min="1" step="0.01" required />
            <flux:input wire:model="description" :label="__('Note')" placeholder="Account or UPI details" />
            <flux:button variant="danger" type="submit">{{ __('Submit withdrawal') }}</flux:button>
        </form>
    </div>

    <div class="overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
        <table class="w-full text-sm">
            <thead class="bg-neutral-50 text-left dark:bg-neutral-900">
                <tr>
                    <th class="px-4 py-3">{{ __('Reference') }}</th>
                    <th class="px-4 py-3">{{ __('Type') }}</th>
                    <th class="px-4 py-3">{{ __('Amount') }}</th>
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                    <th class="px-4 py-3">{{ __('Date') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                @forelse ($transactions as $transaction)
                    <tr wire:key="transaction-{{ $transaction->id }}">
                        <td class="px-4 py-3 font-mono text-xs">{{ $transaction->reference ?? '—' }}</td>
                        <td class="px-4 py-3 capitalize">{{ $transaction->type }}</td>
                        <td class="px-4 py-3">₹{{ number_format((float) $transaction->amount, 2) }}</td>
                        <td class="px-4 py-3">
                            <flux:badge :color="$transaction->status === 'completed' ? 'lime' : ($transaction->status === 'rejected' ? 'red' : 'amber')">{{ ucfirst($transaction->status) }}</flux:badge>
                        </td>
                        <td class="px-4 py-3 text-neutral-500">{{ $transaction->created_at->format('d M Y, H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-neutral-500">{{ __('No wallet activity yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $transactions->links() }}</div>
</div>