<?php

use App\Models\Bid;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Bids')] class extends Component
{
    use WithPagination;

    public string $status = 'all';
    public string $search = '';

    public function mount(): void
    {
        abort_unless(Auth::user()?->hasRole('Admin'), 403);
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function markStatus(Bid $bid, string $status): void
    {
        if (! in_array($status, ['accepted', 'cancelled', 'won', 'lost', 'refunded'], true)) {
            return;
        }

        $bid->update(['status' => $status]);
    }

    public function with(): array
    {
        return [
            'bids' => Bid::query()
                ->with(['user', 'game', 'market'])
                ->when($this->status !== 'all', fn ($query) => $query->where('status', $this->status))
                ->when($this->search !== '', function ($query) {
                    $query->where('selection', 'like', '%'.$this->search.'%')
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', '%'.$this->search.'%'));
                })
                ->latest()
                ->paginate(15),
        ];
    }
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">
    <div class="flex items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">{{ __('Bids') }}</flux:heading>
            <flux:subheading>{{ __('Review all bids and update their outcomes.') }}</flux:subheading>
        </div>

        <div class="flex gap-3">
            <select wire:model.live="status" class="rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-900">
                <option value="all">{{ __('All statuses') }}</option>
                <option value="accepted">{{ __('Accepted') }}</option>
                <option value="won">{{ __('Won') }}</option>
                <option value="lost">{{ __('Lost') }}</option>
                <option value="cancelled">{{ __('Cancelled') }}</option>
                <option value="refunded">{{ __('Refunded') }}</option>
            </select>
            <flux:input wire:model.live.debounce.300ms="search" :label="__('Search')" placeholder="User or selection" />
        </div>
    </div>

    <div class="overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
        <table class="w-full text-sm">
            <thead class="bg-neutral-50 text-left dark:bg-neutral-900">
                <tr>
                    <th class="px-4 py-3">{{ __('User') }}</th>
                    <th class="px-4 py-3">{{ __('Game / Market') }}</th>
                    <th class="px-4 py-3">{{ __('Selection') }}</th>
                    <th class="px-4 py-3">{{ __('Amount') }}</th>
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                @forelse ($bids as $bid)
                    <tr wire:key="admin-bid-{{ $bid->id }}">
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $bid->user->name }}</div>
                            <div class="text-xs text-neutral-500">{{ $bid->user->email }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div>{{ $bid->game->name }}</div>
                            <div class="text-xs text-neutral-500">{{ $bid->market->name }}</div>
                        </td>
                        <td class="px-4 py-3 font-medium">{{ $bid->selection }}</td>
                        <td class="px-4 py-3">₹{{ number_format((float) $bid->amount, 2) }}</td>
                        <td class="px-4 py-3"><flux:badge>{{ ucfirst($bid->status) }}</flux:badge></td>
                        <td class="px-4 py-3 text-right">
                            @if ($bid->status === 'accepted')
                                <flux:button size="sm" variant="primary" wire:click="markStatus({{ $bid->id }}, 'won')">{{ __('Won') }}</flux:button>
                                <flux:button size="sm" variant="ghost" wire:click="markStatus({{ $bid->id }}, 'lost')">{{ __('Lost') }}</flux:button>
                            @else
                                <span class="text-neutral-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-neutral-500">{{ __('No bids found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $bids->links() }}</div>
</div>