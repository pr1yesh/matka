<?php

use App\Models\AuditLog;
use App\Models\Bid;
use App\Models\Game;
use App\Models\Market;
use App\Models\Payout;
use App\Models\Result;
use App\Notifications\ResultDeclaredNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Results')] class extends Component
{
    use WithPagination;

    public ?int $gameId = null;
    public ?int $marketId = null;
    public string $winningSelection = '';
    public string $payoutMultiplier = '9.00';

    public function mount(): void
    {
        abort_unless(Auth::user()?->hasRole('Admin'), 403);
    }

    public function updatedGameId(): void
    {
        $this->marketId = null;
    }

    public function declareResult(): void
    {
        $validated = $this->validate([
            'gameId' => ['required', 'integer', 'exists:games,id'],
            'marketId' => ['required', 'integer', 'exists:markets,id'],
            'winningSelection' => ['required', 'string', 'max:50'],
            'payoutMultiplier' => ['required', 'numeric', 'min:1', 'decimal:0,2'],
        ]);

        try {
            DB::transaction(function () use ($validated) {
                $market = Market::whereKey($validated['marketId'])
                    ->where('game_id', $validated['gameId'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $result = Result::where('game_id', $validated['gameId'])
                    ->where('market_id', $market->id)
                    ->lockForUpdate()
                    ->first();

                if ($result?->settled) {
                    throw new \RuntimeException('This game and market have already been settled.');
                }

                $result ??= new Result;
                $result->fill([
                    'game_id' => $validated['gameId'],
                    'market_id' => $market->id,
                    'winning_selection' => $validated['winningSelection'],
                    'payout_multiplier' => $validated['payoutMultiplier'],
                    'settled' => false,
                    'declared_by' => Auth::id(),
                    'declared_at' => now(),
                ]);
                $result->save();

                $lockedResult = Result::whereKey($result->id)->lockForUpdate()->firstOrFail();

                $bids = Bid::where('game_id', $lockedResult->game_id)
                    ->where('market_id', $lockedResult->market_id)
                    ->where('status', 'accepted')
                    ->lockForUpdate()
                    ->get();

                foreach ($bids as $bid) {
                    if ($bid->selection !== $lockedResult->winning_selection) {
                        $bid->update(['status' => 'lost']);
                        continue;
                    }

                    if (Payout::where('bid_id', $bid->id)->exists()) {
                        continue;
                    }

                    $payoutAmount = round((float) $bid->amount * (float) $lockedResult->payout_multiplier, 2);
                    $walletTransaction = $bid->user->getOrCreateWallet()->credit(
                        (string) $payoutAmount,
                        'credit',
                        'Winning payout for '.$lockedResult->game->name.' / '.$lockedResult->market->name,
                        'WIN-'.Str::upper(Str::random(10))
                    );

                    Payout::create([
                        'result_id' => $lockedResult->id,
                        'bid_id' => $bid->id,
                        'user_id' => $bid->user_id,
                        'bid_amount' => $bid->amount,
                        'payout_amount' => $payoutAmount,
                        'wallet_transaction_id' => $walletTransaction->id,
                    ]);

                    $bid->update(['status' => 'won']);
                }

                $lockedResult->update(['settled' => true]);

                AuditLog::record('result.settled', $lockedResult, [
                    'winning_selection' => $lockedResult->winning_selection,
                    'bid_count' => $bids->count(),
                ]);

                foreach ($bids as $bid) {
                    $bid->user->notify(new ResultDeclaredNotification($lockedResult));
                }
            });
        } catch (\RuntimeException $e) {
            $this->addError('winningSelection', $e->getMessage());
            return;
        }

        $this->reset(['gameId', 'marketId', 'winningSelection', 'payoutMultiplier']);
        $this->payoutMultiplier = '9.00';
    }

    public function with(): array
    {
        return [
            'games' => Game::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'markets' => $this->gameId
                ? Market::where('game_id', $this->gameId)->where('is_active', true)->orderBy('sort_order')->get()
                : collect(),
            'results' => Result::with(['game', 'market', 'declarer'])
                ->latest()
                ->paginate(10),
        ];
    }
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">
    <div>
        <flux:heading size="xl">{{ __('Results') }}</flux:heading>
        <flux:subheading>{{ __('Declare a winning selection and settle accepted bids.') }}</flux:subheading>
    </div>

    <form wire:submit="declareResult" class="grid gap-4 rounded-xl border border-neutral-200 p-5 dark:border-neutral-700 md:grid-cols-2">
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

        <flux:input wire:model="winningSelection" :label="__('Winning selection')" placeholder="For example: 23" required />
        <flux:input wire:model="payoutMultiplier" :label="__('Payout multiplier')" type="number" min="1" step="0.01" required />

        <div class="md:col-span-2">
            <flux:button variant="primary" type="submit">{{ __('Declare and settle') }}</flux:button>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
        <table class="w-full text-sm">
            <thead class="bg-neutral-50 text-left dark:bg-neutral-900">
                <tr>
                    <th class="px-4 py-3">{{ __('Game') }}</th>
                    <th class="px-4 py-3">{{ __('Market') }}</th>
                    <th class="px-4 py-3">{{ __('Winning selection') }}</th>
                    <th class="px-4 py-3">{{ __('Multiplier') }}</th>
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                    <th class="px-4 py-3">{{ __('Declared') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                @forelse ($results as $result)
                    <tr wire:key="result-{{ $result->id }}">
                        <td class="px-4 py-3 font-medium">{{ $result->game->name }}</td>
                        <td class="px-4 py-3">{{ $result->market->name }}</td>
                        <td class="px-4 py-3 font-medium">{{ $result->winning_selection }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $result->payout_multiplier, 2) }}×</td>
                        <td class="px-4 py-3">
                            <flux:badge :color="$result->settled ? 'lime' : 'amber'">{{ $result->settled ? __('Settled') : __('Pending') }}</flux:badge>
                        </td>
                        <td class="px-4 py-3 text-neutral-500">{{ $result->declared_at->format('d M Y, H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-neutral-500">{{ __('No results declared yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $results->links() }}</div>
</div>