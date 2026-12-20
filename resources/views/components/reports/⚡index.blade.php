<?php

use App\Models\Bid;
use App\Models\Payout;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Reports')] class extends Component
{
    public function mount(): void
    {
        abort_unless(Auth::user()?->hasRole('Admin'), 403);
    }

    public function with(): array
    {
        return [
            'deposits' => WalletTransaction::where('type', 'deposit')->where('status', 'completed')->sum('amount'),
            'withdrawals' => WalletTransaction::where('type', 'withdrawal')->where('status', 'completed')->sum('amount'),
            'bidVolume' => Bid::sum('amount'),
            'winningVolume' => Payout::sum('payout_amount'),
            'acceptedBids' => Bid::where('status', 'accepted')->count(),
            'wonBids' => Bid::where('status', 'won')->count(),
            'lostBids' => Bid::where('status', 'lost')->count(),
            'recentTransactions' => WalletTransaction::with('user')->latest()->limit(20)->get(),
        ];
    }
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-4 sm:p-6">
    <div>
        <flux:heading size="xl">{{ __('Reports') }}</flux:heading>
        <flux:subheading>{{ __('Financial and betting activity overview.') }}</flux:subheading>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-neutral-200 p-5 dark:border-neutral-700"><flux:subheading>{{ __('Completed deposits') }}</flux:subheading><div class="mt-2 text-2xl font-semibold">₹{{ number_format((float) $deposits, 2) }}</div></div>
        <div class="rounded-xl border border-neutral-200 p-5 dark:border-neutral-700"><flux:subheading>{{ __('Completed withdrawals') }}</flux:subheading><div class="mt-2 text-2xl font-semibold">₹{{ number_format((float) $withdrawals, 2) }}</div></div>
        <div class="rounded-xl border border-neutral-200 p-5 dark:border-neutral-700"><flux:subheading>{{ __('Total bid volume') }}</flux:subheading><div class="mt-2 text-2xl font-semibold">₹{{ number_format((float) $bidVolume, 2) }}</div></div>
        <div class="rounded-xl border border-neutral-200 p-5 dark:border-neutral-700"><flux:subheading>{{ __('Winning payouts') }}</flux:subheading><div class="mt-2 text-2xl font-semibold">₹{{ number_format((float) $winningVolume, 2) }}</div></div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-neutral-200 p-5 dark:border-neutral-700"><flux:subheading>{{ __('Accepted bids') }}</flux:subheading><div class="mt-2 text-2xl font-semibold">{{ $acceptedBids }}</div></div>
        <div class="rounded-xl border border-neutral-200 p-5 dark:border-neutral-700"><flux:subheading>{{ __('Won bids') }}</flux:subheading><div class="mt-2 text-2xl font-semibold">{{ $wonBids }}</div></div>
        <div class="rounded-xl border border-neutral-200 p-5 dark:border-neutral-700"><flux:subheading>{{ __('Lost bids') }}</flux:subheading><div class="mt-2 text-2xl font-semibold">{{ $lostBids }}</div></div>
    </div>

    <div class="overflow-x-auto rounded-xl border border-neutral-200 dark:border-neutral-700">
        <table class="w-full min-w-[700px] text-sm">
            <thead class="bg-neutral-50 text-left dark:bg-neutral-900"><tr><th class="px-4 py-3">{{ __('User') }}</th><th class="px-4 py-3">{{ __('Type') }}</th><th class="px-4 py-3">{{ __('Amount') }}</th><th class="px-4 py-3">{{ __('Status') }}</th><th class="px-4 py-3">{{ __('Date') }}</th></tr></thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                @forelse ($recentTransactions as $transaction)
                    <tr><td class="px-4 py-3">{{ $transaction->user->name }}</td><td class="px-4 py-3 capitalize">{{ $transaction->type }}</td><td class="px-4 py-3">₹{{ number_format((float) $transaction->amount, 2) }}</td><td class="px-4 py-3">{{ ucfirst($transaction->status) }}</td><td class="px-4 py-3 text-neutral-500">{{ $transaction->created_at->format('d M Y, H:i') }}</td></tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-neutral-500">{{ __('No transactions found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>