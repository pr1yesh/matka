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
            'myLostBids' => $user->bids()->where('status', 'lost')->count(),
            'recentBids' => $user->bids()->with(['game', 'market'])->latest()->limit(6)->get(),
            'recentResults' => Result::with(['game', 'market'])->latest()->limit(5)->get(),
            'liveMarkets' => Market::with('game')
                ->where('is_active', true)
                ->whereHas('game', fn ($query) => $query->where('is_active', true))
                ->orderBy('sort_order')
                ->limit(4)
                ->get(),
        ];

        if ($user->hasRole('Admin')) {
            $data += [
                'userCount' => User::count(),
                'gameCount' => Game::where('is_active', true)->count(),
                'marketCount' => Market::where('is_active', true)->count(),
                'pendingTransactions' => WalletTransaction::where('status', 'pending')->count(),
                'acceptedBidCount' => Bid::where('status', 'accepted')->count(),
                'payoutTotal' => Payout::sum('payout_amount'),
                'settledResults' => Result::where('settled', true)->count(),
            ];
        }

        return $data;
    }
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-5 p-4 sm:gap-6 sm:p-6 lg:p-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="premium-kicker">{{ now()->format('l, d M Y') }}</p>
            <flux:heading size="xl" class="mt-1 text-white">{{ __('Welcome back, :name', ['name' => auth()->user()->name]) }}</flux:heading>
            <flux:subheading class="text-[#8d98aa]">{{ __('Everything happening across your platform today.') }}</flux:subheading>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('wallet.index') }}" wire:navigate class="inline-flex h-11 items-center justify-center rounded-xl border border-white/10 bg-white/[0.035] px-4 text-sm font-semibold text-white transition hover:border-[#d4af62]/30">{{ __('Wallet') }}</a>
            <a href="{{ route('bids.place') }}" wire:navigate class="inline-flex h-11 items-center justify-center rounded-xl bg-[#d4af62] px-4 text-sm font-bold text-[#101827] shadow-lg shadow-[#d4af62]/10 transition hover:-translate-y-0.5 hover:bg-[#e2c274]">{{ __('Place bid') }}</a>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="premium-card-gold premium-card min-h-40 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-[#604820]">{{ __('Available balance') }}</p>
                <span class="rounded-full border border-[#604820]/15 bg-white/20 px-2.5 py-1 text-[10px] font-bold">INR</span>
            </div>
            <div>
                <p class="text-3xl font-black tracking-tight sm:text-4xl">₹{{ number_format((float) $walletBalance, 2) }}</p>
                <a href="{{ route('wallet.index') }}" wire:navigate class="mt-3 inline-flex text-sm font-bold">{{ __('Manage wallet') }} <span class="ml-1">→</span></a>
            </div>
        </div>

        @foreach ([
            ['label' => __('Total bids'), 'value' => $myBidCount, 'icon' => 'ticket', 'tone' => 'text-[#d4af62]'],
            ['label' => __('Active bids'), 'value' => $myPendingBids, 'icon' => 'clock', 'tone' => 'text-sky-300'],
            ['label' => __('Won bids'), 'value' => $myWonBids, 'icon' => 'trophy', 'tone' => 'text-emerald-300'],
        ] as $metric)
            <div class="premium-card min-h-40">
                <div class="flex items-start justify-between">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-[#8d98aa]">{{ $metric['label'] }}</p>
                    <div class="flex size-10 items-center justify-center rounded-xl border border-white/8 bg-white/[0.04] {{ $metric['tone'] }}">
                        <flux:icon :name="$metric['icon']" class="size-4" />
                    </div>
                </div>
                <p class="mt-6 text-4xl font-bold tracking-tight text-white">{{ $metric['value'] }}</p>
                <p class="mt-2 text-xs text-[#69758a]">{{ __('Personal activity') }}</p>
            </div>
        @endforeach
    </div>

    @if (auth()->user()->hasRole('Admin'))
        <section class="premium-surface p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div><p class="premium-kicker">{{ __('Operations') }}</p><h2 class="mt-1 font-semibold text-white">{{ __('Platform overview') }}</h2></div>
                <div class="flex gap-2">
                    <a href="{{ route('reports.index') }}" wire:navigate class="rounded-lg border border-white/8 px-3 py-2 text-xs font-semibold text-[#dfe4ec] transition hover:border-[#d4af62]/30">{{ __('Reports') }}</a>
                    <a href="{{ route('bids.index') }}" wire:navigate class="rounded-lg border border-white/8 px-3 py-2 text-xs font-semibold text-[#dfe4ec] transition hover:border-[#d4af62]/30">{{ __('Review bids') }}</a>
                </div>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-white/[0.07] bg-white/[0.07] lg:grid-cols-6">
                @foreach ([
                    ['label' => __('Users'), 'value' => $userCount],
                    ['label' => __('Games'), 'value' => $gameCount],
                    ['label' => __('Markets'), 'value' => $marketCount],
                    ['label' => __('Pending'), 'value' => $pendingTransactions],
                    ['label' => __('Accepted bids'), 'value' => $acceptedBidCount],
                    ['label' => __('Settled'), 'value' => $settledResults],
                ] as $metric)
                    <div class="bg-[#101724] px-4 py-4"><p class="text-[11px] text-[#7f8998]">{{ $metric['label'] }}</p><p class="mt-2 text-xl font-bold text-white">{{ $metric['value'] }}</p></div>
                @endforeach
            </div>
        </section>
    @endif

    <section>
        <div class="mb-3 flex items-end justify-between">
            <div><p class="premium-kicker">{{ __('Live now') }}</p><h2 class="mt-1 text-lg font-semibold text-white">{{ __('Active markets') }}</h2></div>
            <a href="{{ route('bids.place') }}" wire:navigate class="text-xs font-semibold text-[#d4af62]">{{ __('View markets') }} →</a>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @forelse ($liveMarkets as $market)
                <article class="premium-card group min-h-40">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-white">{{ $market->game->name }}</p>
                            <p class="mt-1 text-xs text-[#8d98aa]">{{ $market->name }}</p>
                        </div>
                        <span class="flex size-2.5 shrink-0 rounded-full bg-emerald-400 shadow-[0_0_12px_rgba(52,211,153,.75)]"></span>
                    </div>
                    <div class="mt-6 grid grid-cols-2 gap-2">
                        <div class="rounded-lg border border-white/[0.06] bg-white/[0.025] px-3 py-2.5"><p class="text-[10px] text-[#69758a]">{{ __('Close') }}</p><p class="mt-1 text-sm font-bold text-white">{{ $market->closing_time ? substr($market->closing_time, 0, 5) : '—' }}</p></div>
                        <div class="rounded-lg border border-white/[0.06] bg-white/[0.025] px-3 py-2.5"><p class="text-[10px] text-[#69758a]">{{ __('Result') }}</p><p class="mt-1 text-sm font-bold text-[#d4af62]">{{ $market->result_time ? substr($market->result_time, 0, 5) : '—' }}</p></div>
                    </div>
                    <a href="{{ route('bids.place') }}" wire:navigate class="mt-4 flex items-center justify-between text-xs font-semibold text-[#d4af62] opacity-80 transition group-hover:opacity-100"><span>{{ __('Place bid') }}</span><span>→</span></a>
                </article>
            @empty
                <div class="premium-surface col-span-full px-5 py-10 text-center text-sm text-[#8d98aa]">{{ __('No active markets available.') }}</div>
            @endforelse
        </div>
    </section>

    <div class="grid gap-5 xl:grid-cols-[1.15fr_.85fr]">
        <section class="premium-surface overflow-hidden">
            <header class="flex items-center justify-between border-b border-white/[0.07] px-5 py-4">
                <div><p class="premium-kicker">{{ __('Activity') }}</p><h2 class="mt-1 font-semibold text-white">{{ __('Recent bids') }}</h2></div>
                <a href="{{ route('bids.place') }}" wire:navigate class="text-xs font-semibold text-[#d4af62]">{{ __('View all') }} →</a>
            </header>
            <div class="divide-y divide-white/[0.055]">
                @forelse ($recentBids as $bid)
                    <div class="flex items-center gap-3 px-5 py-4">
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-white/[0.07] bg-white/[0.035] text-sm font-bold text-[#d4af62]">{{ substr($bid->selection, 0, 2) }}</div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-white">{{ $bid->game->name }} <span class="text-[#69758a]">/</span> {{ $bid->market->name }}</p>
                            <p class="mt-1 text-xs text-[#7f8998]">{{ $bid->placed_at->format('d M · H:i') }}</p>
                        </div>
                        <div class="text-right"><p class="font-bold text-white">₹{{ number_format((float) $bid->amount, 2) }}</p><p class="mt-1 text-xs capitalize text-[#d4af62]">{{ $bid->status }}</p></div>
                    </div>
                @empty
                    <div class="px-5 py-12 text-center text-sm text-[#8d98aa]">{{ __('No bids yet.') }}</div>
                @endforelse
            </div>
        </section>

        <section class="premium-surface overflow-hidden">
            <header class="flex items-center justify-between border-b border-white/[0.07] px-5 py-4">
                <div><p class="premium-kicker">{{ __('Official') }}</p><h2 class="mt-1 font-semibold text-white">{{ __('Recent results') }}</h2></div>
                @if (auth()->user()->hasRole('Admin'))
                    <a href="{{ route('results.index') }}" wire:navigate class="text-xs font-semibold text-[#d4af62]">{{ __('Declare') }}</a>
                @endif
            </header>
            <div class="divide-y divide-white/[0.055]">
                @forelse ($recentResults as $result)
                    <div class="flex items-center gap-3 px-5 py-4">
                        <div class="flex size-11 shrink-0 items-center justify-center rounded-full border border-[#d4af62]/30 bg-[#d4af62]/10 text-lg font-black text-[#d4af62]">{{ $result->winning_selection }}</div>
                        <div class="min-w-0 flex-1"><p class="truncate font-semibold text-white">{{ $result->game->name }} <span class="text-[#69758a]">/</span> {{ $result->market->name }}</p><p class="mt-1 text-xs text-[#7f8998]">{{ $result->declared_at->format('d M Y · H:i') }}</p></div>
                        <span class="premium-status {{ $result->settled ? 'border-emerald-400/20 bg-emerald-400/8 text-emerald-300' : 'border-amber-400/20 bg-amber-400/8 text-amber-300' }}">{{ $result->settled ? __('Settled') : __('Pending') }}</span>
                    </div>
                @empty
                    <div class="px-5 py-12 text-center text-sm text-[#8d98aa]">{{ __('No results declared yet.') }}</div>
                @endforelse
            </div>
        </section>
    </div>
</div>