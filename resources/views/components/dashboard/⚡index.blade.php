<?php

use App\Models\Bid;
use App\Models\Game;
use App\Models\Market;
use App\Models\Payout;
use App\Models\Result;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Dashboard')] class extends Component
{
    public function with(): array
    {
        $user = Auth::user();
        $wallet = $user->getOrCreateWallet();

        $data = [
            'walletBalance' => $wallet->balance,
            'myBidCount' => $user->bids()->count(),
            'myPendingBids' => $user->bids()->where('status', 'accepted')->count(),
            'myWonBids' => $user->bids()->where('status', 'won')->count(),
            'recentBids' => $user->bids()->with(['game', 'market'])->latest()->limit(8)->get(),
            'recentResults' => Result::with(['game', 'market'])->latest()->limit(5)->get(),
        ];

        if ($user->hasRole('Admin')) {
            $data += [
                'userCount' => User::count(),
                'gameCount' => Game::where('is_active', true)->count(),
                'marketCount' => Market::where('is_active', true)->count(),
                'pendingTransactions' => WalletTransaction::where('status', 'pending')->count(),
                'acceptedBidCount' => Bid::where('status', 'accepted')->count(),
                'payoutTotal' => Payout::sum('payout_amount'),
            ];
        }

        return $data;
    }
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-4 sm:p-6">
    <div>
        <flux:heading size="xl">{{ __('Dashboard') }}</flux:heading>
        <flux:subheading>{{ __('Welcome back, :name', ['name' => auth()->user()->name]) }}</flux:subheading>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-neutral-200 p-5 dark:border-neutral-700">
            <flux:subheading>{{ __('Wallet balance') }}</flux:subheading>
            <div class="mt-2 text-2xl font-semibold">₹{{ number_format((float) $walletBalance, 2) }}</div>
        </div>
        <div class="rounded-xl border border-neutral-200 p-5 dark:border-neutral-700">
            <flux:subheading>{{ __('Total bids') }}</flux:subheading>
            <div class="mt-2 text-2xl font-semibold">{{ $myBidCount }}</div>
        </div>
        <div class="rounded-xl border border-neutral-200 p-5 dark:border-neutral-700">
            <flux:subheading>{{ __('Active bids') }}</flux:subheading>
            <div class="mt-2 text-2xl font-semibold">{{ $myPendingBids }}</div>
        </div>
        <div class="rounded-xl border border-neutral-200 p-5 dark:border-neutral-700">
            <flux:subheading>{{ __('Won bids') }}</flux:subheading>
            <div class="mt-2 text-2xl font-semibold">{{ $myWonBids }}</div>
        </div>
    </div>

    @if (auth()->user()->hasRole('Admin'))
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-neutral-200 p-5 dark:border-neutral-700">
                <flux:subheading>{{ __('Users') }}</flux:subheading>
                <div class="mt-2 text-2xl font-semibold">{{ $userCount }}</div>
            </div>
            <div class="rounded-xl border border-neutral-200 p-5 dark:border-neutral-700">
                <flux:subheading>{{ __('Active markets') }}</flux:subheading>
                <div class="mt-2 text-2xl font-semibold">{{ $marketCount }}</div>
            </div>
            <div class="rounded-xl border border-neutral-200 p-5 dark:border-neutral-700">
                <flux:subheading>{{ __('Pending transactions') }}</flux:subheading>
                <div class="mt-2 text-2xl font-semibold">{{ $pendingTransactions }}</div>
            </div>
            <div class="rounded-xl border border-neutral-200 p-5 dark:border-neutral-700">
                <flux:subheading>{{ __('Total payouts') }}</flux:subheading>
                <div class="mt-2 text-2xl font-semibold">₹{{ number_format((float) $payoutTotal, 2) }}</div>
            </div>
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-2">
        <div class="overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
            <div class="border-b border-neutral-200 px-5 py-4 dark:border-neutral-700"><flux:heading>{{ __('Recent bids') }}</flux:heading></div>
            <div class="divide-y divide-neutral-200 dark:divide-neutral-700">
                @forelse ($recentBids as $bid)
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <div><div class="font-medium">{{ $bid->game->name }} · {{ $bid->market->name }}</div><div class="text-xs text-neutral-500">{{ __('Selection') }}: {{ $bid->selection }}</div></div>
                        <div class="text-right"><div class="font-medium">₹{{ number_format((float) $bid->amount, 2) }}</div><div class="text-xs text-neutral-500">{{ ucfirst($bid->status) }}</div></div>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-neutral-500">{{ __('No bids yet.') }}</div>
                @endforelse
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
            <div class="border-b border-neutral-200 px-5 py-4 dark:border-neutral-700"><flux:heading>{{ __('Recent results') }}</flux:heading></div>
            <div class="divide-y divide-neutral-200 dark:divide-neutral-700">
                @forelse ($recentResults as $result)
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <div><div class="font-medium">{{ $result->game->name }} · {{ $result->market->name }}</div><div class="text-xs text-neutral-500">{{ $result->declared_at->format('d M Y, H:i') }}</div></div>
                        <div class="font-semibold">{{ $result->winning_selection }}</div>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-neutral-500">{{ __('No results declared yet.') }}</div>
                @endforelse
            </div>
        </div>
    </div>
</div>