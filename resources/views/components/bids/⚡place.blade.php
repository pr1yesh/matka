<?php

use App\Models\Bid;
use App\Models\Game;
use App\Models\Market;
use App\Models\AuditLog;
use App\Notifications\BidPlacedNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Place bid')] class extends Component
{
    use WithPagination;

    public ?int $gameId = null;
    public ?int $marketId = null;
    public string $selection = '';
    public string $amount = '';

    public function updatedGameId(): void
    {
        $this->marketId = null;
    }

    public function placeBid(): void
    {
        $validated = $this->validate([
            'gameId' => ['required', 'integer', 'exists:games,id'],
            'marketId' => ['required', 'integer', 'exists:markets,id'],
            'selection' => ['required', 'string', 'max:50'],
            'amount' => ['required', 'numeric', 'min:1', 'decimal:0,2'],
        ]);

        try {
            $bid = DB::transaction(function () use ($validated) {
                $game = Game::whereKey($validated['gameId'])->lockForUpdate()->firstOrFail();
                $market = Market::whereKey($validated['marketId'])
                    ->where('game_id', $game->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $game->is_active || ! $market->is_active) {
                    throw new \RuntimeException('This game or market is inactive.');
                }

                if ($market->closing_time) {
                    $hours = (int) substr($market->closing_time, 0, 2);
                    $minutes = (int) substr($market->closing_time, 3, 2);
                    $seconds = (int) substr($market->closing_time, 6, 2);
                    $closing = now()->startOfDay()->addSeconds(($hours * 3600) + ($minutes * 60) + $seconds);

                    if (now()->greaterThanOrEqualTo($closing)) {
                        throw new \RuntimeException('The market closing time has passed.');
                    }
                }

                $wallet = Auth::user()->getOrCreateWallet();
                $walletTransaction = $wallet->debit(
                    (string) $validated['amount'],
                    'debit',
                    'Bid for '.$game->name.' / '.$market->name,
                    'BID-'.Str::upper(Str::random(10))
                );

                $bid = Bid::create([
                    'user_id' => Auth::id(),
                    'game_id' => $game->id,
                    'market_id' => $market->id,
                    'selection' => $validated['selection'],
                    'amount' => $validated['amount'],
                    'status' => 'accepted',
                    'wallet_transaction_id' => $walletTransaction->id,
                    'placed_at' => now(),
                ]);

                Auth::user()->notify(new BidPlacedNotification($bid));
                AuditLog::record('bid.placed', $bid, [
                    'game_id' => $bid->game_id,
                    'market_id' => $bid->market_id,
                    'amount' => $bid->amount,
                ]);

                return $bid;
            });
        } catch (\RuntimeException $e) {
            $this->addError('amount', $e->getMessage());
            return;
        }

        $this->reset(['gameId', 'marketId', 'selection', 'amount']);
    }

    public function cancel(Bid $bid): void
    {
        abort_unless($bid->user_id === Auth::id(), 403);

        if ($bid->status !== 'accepted') {
            return;
        }

        if ($bid->market->closing_time) {
            $hours = (int) substr($bid->market->closing_time, 0, 2);
            $minutes = (int) substr($bid->market->closing_time, 3, 2);
            $seconds = (int) substr($bid->market->closing_time, 6, 2);
            $closing = now()->startOfDay()->addSeconds(($hours * 3600) + ($minutes * 60) + $seconds);

            if (now()->greaterThanOrEqualTo($closing)) {
                $this->addError('amount', 'Cancelled bids are only allowed before market closing.');
                return;
            }
        }

        DB::transaction(function () use ($bid) {
            $locked = Bid::whereKey($bid->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'accepted') {
                return;
            }

            Auth::user()->getOrCreateWallet()->credit(
                (string) $locked->amount,
                'credit',
                'Bid cancellation refund',
                'REF-'.Str::upper(Str::random(10))
            );

            $locked->update(['status' => 'refunded']);
        });
    }

    public function with(): array
    {
        $games = Game::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $markets = $this->gameId
            ? Market::query()->where('game_id', $this->gameId)->where('is_active', true)->orderBy('sort_order')->get()
            : collect();

        return [
            'games' => $games,
            'markets' => $markets,
            'bids' => Bid::query()->with(['game', 'market'])
                ->where('user_id', Auth::id())
                ->latest()
                ->paginate(10),
            'walletBalance' => Auth::user()->getOrCreateWallet()->balance,
        ];
    }
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-5 p-4 sm:gap-6 sm:p-6 lg:p-8">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="premium-kicker">{{ __('Betting desk') }}</p>
            <flux:heading size="xl" class="mt-1 text-white">{{ __('Place bid') }}</flux:heading>
            <flux:subheading class="text-[#8d98aa]">{{ __('Choose a market and confirm your stake.') }}</flux:subheading>
        </div>
        <div class="premium-surface px-4 py-3">
            <p class="text-xs text-[#8d98aa]">{{ __('Available balance') }}</p>
            <p class="mt-1 text-lg font-bold text-[#d4af62]">₹{{ number_format((float) $walletBalance, 2) }}</p>
        </div>
    </div>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1.15fr)_minmax(320px,.85fr)]">
        <form wire:submit="placeBid" class="premium-surface grid gap-5 p-5 sm:p-6 md:grid-cols-2">
            <div>
                <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.12em] text-[#8d98aa]">{{ __('Game') }}</label>
                <select wire:model.live="gameId" class="premium-input-shell w-full px-3 py-3" required>
                    <option value="">{{ __('Select a game') }}</option>
                    @foreach ($games as $game)
                        <option value="{{ $game->id }}">{{ $game->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.12em] text-[#8d98aa]">{{ __('Market') }}</label>
                <select wire:model="marketId" class="premium-input-shell w-full px-3 py-3" required>
                    <option value="">{{ __('Select a market') }}</option>
                    @foreach ($markets as $market)
                        <option value="{{ $market->id }}">{{ $market->name }}</option>
                    @endforeach
                </select>
            </div>

            <flux:input wire:model="selection" :label="__('Selection / number')" placeholder="For example: 23" required class="premium-input-shell" />
            <flux:input wire:model="amount" :label="__('Stake amount')" type="number" min="1" step="0.01" required class="premium-input-shell" />

            @error('amount')
                <div class="md:col-span-2 rounded-xl border border-red-400/20 bg-red-400/8 px-4 py-3 text-sm text-red-300">{{ $message }}</div>
            @enderror

            <div class="md:col-span-2">
                <flux:button variant="primary" type="submit" class="w-full bg-[#d4af62]! text-[#101827]! hover:bg-[#e2c274]! sm:w-auto">
                    {{ __('Confirm bid') }}
                </flux:button>
            </div>
        </form>

        <aside class="premium-card-gold premium-card min-h-56 flex flex-col justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#604820]">{{ __('Smart tip') }}</p>
                <p class="mt-3 text-2xl font-bold leading-tight text-[#101827]">{{ __('Review closing time before placing your bid.') }}</p>
            </div>
            <p class="mt-8 text-sm leading-6 text-[#574522]">{{ __('Bids may only be cancelled before the selected market closes. Your wallet is debited immediately after acceptance.') }}</p>
        </aside>
    </div>

    <section class="premium-surface overflow-hidden">
        <header class="flex items-center justify-between border-b border-white/[0.07] px-5 py-4">
            <div><p class="premium-kicker">{{ __('History') }}</p><flux:heading class="mt-1 text-white">{{ __('My bids') }}</flux:heading></div>
        </header>

        <div class="overflow-x-auto">
            <table class="premium-table min-w-[720px]">
                <thead><tr><th>{{ __('Game') }}</th><th>{{ __('Market') }}</th><th>{{ __('Selection') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th class="text-right">{{ __('Action') }}</th></tr></thead>
                <tbody>
                    @forelse ($bids as $bid)
                        <tr wire:key="bid-{{ $bid->id }}">
                            <td class="font-semibold text-white">{{ $bid->game->name }}</td>
                            <td>{{ $bid->market->name }}</td>
                            <td><span class="rounded-lg border border-[#d4af62]/20 bg-[#d4af62]/8 px-2.5 py-1 font-bold text-[#d4af62]">{{ $bid->selection }}</span></td>
                            <td class="font-semibold">₹{{ number_format((float) $bid->amount, 2) }}</td>
                            <td><span class="premium-status border-white/10 bg-white/[0.04] text-[#dfe4ec]">{{ ucfirst($bid->status) }}</span></td>
                            <td class="text-right">
                                @if ($bid->status === 'accepted')
                                    <flux:button size="sm" variant="danger" wire:click="cancel({{ $bid->id }})" wire:confirm="Cancel and refund this bid?">{{ __('Cancel') }}</flux:button>
                                @else
                                    <span class="text-[#596579]">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-12 text-center text-[#8d98aa]">{{ __('No bids yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div>{{ $bids->links() }}</div>
</div>