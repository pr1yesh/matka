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

<div class="flex h-full w-full flex-1 flex-col gap-5 p-4 sm:gap-6 sm:p-6 lg:p-8">
    <div>
        <p class="premium-kicker">{{ __('Financial center') }}</p>
        <flux:heading size="xl" class="mt-1 text-white">{{ __('Wallet') }}</flux:heading>
        <flux:subheading class="text-[#8d98aa]">{{ __('Manage deposits and withdrawals securely.') }}</flux:subheading>
    </div>

    <div class="grid gap-5 xl:grid-cols-[minmax(280px,.75fr)_minmax(0,1.25fr)]">
        <section class="premium-card-gold premium-card min-h-56 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#604820]">{{ __('Available balance') }}</p>
                <span class="rounded-full border border-[#604820]/15 bg-white/20 px-2.5 py-1 text-xs font-bold">INR</span>
            </div>
            <div>
                <p class="text-4xl font-bold tracking-tight">₹{{ number_format((float) $wallet->balance, 2) }}</p>
                <p class="mt-2 text-sm text-[#604820]">{{ __('Ready for betting') }}</p>
            </div>
        </section>

        <div class="grid gap-4 sm:grid-cols-2">
            <form wire:submit="requestDeposit" class="premium-surface grid content-start gap-4 p-5">
                <div class="flex items-center justify-between"><flux:heading class="text-white">{{ __('Deposit') }}</flux:heading><span class="size-2 rounded-full bg-emerald-400 shadow-[0_0_14px_rgba(52,211,153,.7)]"></span></div>
                <flux:input wire:model="amount" :label="__('Amount')" type="number" min="1" step="0.01" required class="premium-input-shell" />
                <flux:input wire:model="description" :label="__('Reference')" placeholder="UPI / bank reference" class="premium-input-shell" />
                <flux:button variant="primary" type="submit" class="mt-1 bg-[#d4af62]! text-[#101827]!">{{ __('Submit deposit') }}</flux:button>
            </form>

            <form wire:submit="requestWithdrawal" class="premium-surface grid content-start gap-4 p-5">
                <div class="flex items-center justify-between"><flux:heading class="text-white">{{ __('Withdrawal') }}</flux:heading><span class="size-2 rounded-full bg-[#d4af62] shadow-[0_0_14px_rgba(212,175,98,.6)]"></span></div>
                <flux:input wire:model="amount" :label="__('Amount')" type="number" min="1" step="0.01" required class="premium-input-shell" />
                <flux:input wire:model="description" :label="__('Destination')" placeholder="Account or UPI details" class="premium-input-shell" />
                <flux:button variant="danger" type="submit" class="mt-1">{{ __('Submit withdrawal') }}</flux:button>
            </form>
        </div>
    </div>

    <section class="premium-surface overflow-hidden">
        <header class="border-b border-white/[0.07] px-5 py-4"><p class="premium-kicker">{{ __('Ledger') }}</p><flux:heading class="mt-1 text-white">{{ __('Wallet activity') }}</flux:heading></header>
        <div class="overflow-x-auto">
            <table class="premium-table min-w-[700px]">
                <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Type') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th>{{ __('Date') }}</th></tr></thead>
                <tbody>
                    @forelse ($transactions as $transaction)
                        <tr wire:key="transaction-{{ $transaction->id }}">
                            <td class="font-mono text-xs text-[#8d98aa]">{{ $transaction->reference ?? '—' }}</td>
                            <td class="capitalize text-white">{{ $transaction->type }}</td>
                            <td class="font-semibold">₹{{ number_format((float) $transaction->amount, 2) }}</td>
                            <td>
                                <span class="premium-status {{ $transaction->status === 'completed' ? 'border-emerald-400/20 bg-emerald-400/8 text-emerald-300' : ($transaction->status === 'rejected' ? 'border-red-400/20 bg-red-400/8 text-red-300' : 'border-amber-400/20 bg-amber-400/8 text-amber-300') }}">
                                    {{ ucfirst($transaction->status) }}
                                </span>
                            </td>
                            <td class="text-[#8d98aa]">{{ $transaction->created_at->format('d M Y · H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-12 text-center text-[#8d98aa]">{{ __('No wallet activity yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div>{{ $transactions->links() }}</div>
</div>