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
        ];
    }
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">
    <div>
        <flux:heading size="xl">{{ __('Place bid') }}</flux:heading>
        <flux:subheading>{{ __('Choose a game, market, selection, and stake.') }}</flux:subheading>
    </div>

    <form wire:submit="placeBid" class="grid gap-4 rounded-xl border border-neutral-200 p-5 dark:border-neutral-700 md:grid-cols-2">
        <div>
            <label class="mb-2 block text-sm font-medium">{{ __('Game') }}</label>
            <select wire:model.live="gameId" class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-900" required>
                <option value="">{{ __('Select a game') }}</option>
                @foreach ($games as $game)
                    <option value="{{ $game->id }}">{{ $game->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-2 block text-sm font-medium">{{ __('Market') }}</label>
            <select wire:model="marketId" class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-900" required>
                <option value="">{{ __('Select a market') }}</option>
                @foreach ($markets as $market)
                    <option value="{{ $market->id }}">{{ $market->name }}</option>
                @endforeach
            </select>
        </div>

        <flux:input wire:model="selection" :label="__('Selection / number')" placeholder="For example: 23" required />
        <flux:input wire:model="amount" :label="__('Amount')" type="number" min="1" step="0.01" required />

        <div class="md:col-span-2">
            <flux:button variant="primary" type="submit">{{ __('Place bid') }}</flux:button>
        </div>
    </form>

    @error('amount')
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300">{{ $message }}</div>
    @enderror

    <div class="overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
        <table class="w-full text-sm">
            <thead class="bg-neutral-50 text-left dark:bg-neutral-900">
                <tr>
                    <th class="px-4 py-3">{{ __('Game') }}</th>
                    <th class="px-4 py-3">{{ __('Market') }}</th>
                    <th class="px-4 py-3">{{ __('Selection') }}</th>
                    <th class="px-4 py-3">{{ __('Amount') }}</th>
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                @forelse ($bids as $bid)
                    <tr wire:key="bid-{{ $bid->id }}">
                        <td class="px-4 py-3 font-medium">{{ $bid->game->name }}</td>
                        <td class="px-4 py-3">{{ $bid->market->name }}</td>
                        <td class="px-4 py-3">{{ $bid->selection }}</td>
                        <td class="px-4 py-3">₹{{ number_format((float) $bid->amount, 2) }}</td>
                        <td class="px-4 py-3"><flux:badge>{{ ucfirst($bid->status) }}</flux:badge></td>
                        <td class="px-4 py-3 text-right">
                            @if ($bid->status === 'accepted')
                                <flux:button size="sm" variant="danger" wire:click="cancel({{ $bid->id }})" wire:confirm="Cancel and refund this bid?">{{ __('Cancel') }}</flux:button>
                            @else
                                <span class="text-neutral-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-neutral-500">{{ __('No bids yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $bids->links() }}</div>
</div>