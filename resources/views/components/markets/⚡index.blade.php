<?php

use App\Models\Game;
use App\Models\Market;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Markets')] class extends Component
{
    use WithPagination;

    public ?int $gameId = null;
    public string $name = '';
    public ?string $openingTime = null;
    public ?string $closingTime = null;
    public ?string $resultTime = null;
    public bool $isActive = true;
    public int $sortOrder = 0;
    public ?int $editingId = null;
    public bool $showForm = false;
    public string $search = '';

    public function mount(): void
    {
        abort_unless(Auth::user()?->hasRole('Admin'), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openCreateForm(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(Market $market): void
    {
        $this->editingId = $market->id;
        $this->gameId = $market->game_id;
        $this->name = $market->name;
        $this->openingTime = $market->opening_time ? substr($market->opening_time, 0, 5) : null;
        $this->closingTime = $market->closing_time ? substr($market->closing_time, 0, 5) : null;
        $this->resultTime = $market->result_time ? substr($market->result_time, 0, 5) : null;
        $this->isActive = $market->is_active;
        $this->sortOrder = $market->sort_order;
        $this->showForm = true;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'gameId' => ['required', 'integer', 'exists:games,id'],
            'name' => ['required', 'string', 'max:100'],
            'openingTime' => ['nullable', 'date_format:H:i'],
            'closingTime' => ['nullable', 'date_format:H:i'],
            'resultTime' => ['nullable', 'date_format:H:i'],
            'isActive' => ['boolean'],
            'sortOrder' => ['integer', 'min:0'],
        ]);

        $slug = Str::slug($validated['name']);
        $number = 2;
        $base = $slug;

        while (Market::where('game_id', $validated['gameId'])
            ->where('slug', $slug)
            ->when($this->editingId, fn ($query) => $query->whereKeyNot($this->editingId))
            ->exists()) {
            $slug = $base.'-'.$number++;
        }

        $data = [
            'game_id' => $validated['gameId'],
            'name' => $validated['name'],
            'slug' => $slug,
            'opening_time' => $validated['openingTime'],
            'closing_time' => $validated['closingTime'],
            'result_time' => $validated['resultTime'],
            'is_active' => $validated['isActive'],
            'sort_order' => $validated['sortOrder'],
        ];

        if ($this->editingId) {
            Market::findOrFail($this->editingId)->update($data);
        } else {
            Market::create($data);
        }

        $this->resetForm();
    }

    public function toggle(Market $market): void
    {
        $market->update(['is_active' => ! $market->is_active]);
    }

    public function delete(Market $market): void
    {
        $market->delete();
    }

    private function resetForm(): void
    {
        $this->reset(['gameId', 'name', 'openingTime', 'closingTime', 'resultTime', 'isActive', 'sortOrder', 'editingId', 'showForm']);
        $this->isActive = true;
        $this->sortOrder = 0;
    }

    public function with(): array
    {
        return [
            'games' => Game::query()->orderBy('sort_order')->orderBy('name')->get(),
            'markets' => Market::query()
                ->with('game')
                ->when($this->search !== '', function ($query) {
                    $query->where('name', 'like', '%'.$this->search.'%')
                        ->orWhereHas('game', fn ($gameQuery) => $gameQuery->where('name', 'like', '%'.$this->search.'%'));
                })
                ->orderBy('sort_order')
                ->orderBy('name')
                ->paginate(10),
        ];
    }
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">{{ __('Markets') }}</flux:heading>
            <flux:subheading>{{ __('Manage betting sessions for each game.') }}</flux:subheading>
        </div>
        <flux:button variant="primary" wire:click="openCreateForm">{{ __('Add market') }}</flux:button>
    </div>

    @if ($showForm)
        <form wire:submit="save" class="grid gap-4 rounded-xl border border-neutral-200 p-5 dark:border-neutral-700 md:grid-cols-2">
            <div>
                <label class="mb-2 block text-sm font-medium">{{ __('Game') }}</label>
                <select wire:model="gameId" class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-700 dark:bg-neutral-900" required>
                    <option value="">{{ __('Select a game') }}</option>
                    @foreach ($games as $game)
                        <option value="{{ $game->id }}">{{ $game->name }}</option>
                    @endforeach
                </select>
            </div>
            <flux:input wire:model="name" :label="__('Name')" placeholder="Open" required />
            <flux:input wire:model="openingTime" :label="__('Opening time')" type="time" />
            <flux:input wire:model="closingTime" :label="__('Closing time')" type="time" />
            <flux:input wire:model="resultTime" :label="__('Result time')" type="time" />
            <flux:input wire:model="sortOrder" :label="__('Sort order')" type="number" min="0" />
            <flux:checkbox wire:model="isActive" :label="__('Active')" />

            <div class="flex items-end gap-3 md:col-span-2">
                <flux:button variant="primary" type="submit">{{ $editingId ? __('Update market') : __('Create market') }}</flux:button>
                <flux:button variant="ghost" type="button" wire:click="$set('showForm', false)">{{ __('Cancel') }}</flux:button>
            </div>
        </form>
    @endif

    <div class="flex justify-end">
        <flux:input wire:model.live.debounce.300ms="search" :label="__('Search')" placeholder="Search markets" class="w-full max-w-xs" />
    </div>

    <div class="overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
        <table class="w-full text-sm">
            <thead class="bg-neutral-50 text-left dark:bg-neutral-900">
                <tr>
                    <th class="px-4 py-3">{{ __('Market') }}</th>
                    <th class="px-4 py-3">{{ __('Game') }}</th>
                    <th class="px-4 py-3">{{ __('Schedule') }}</th>
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                @forelse ($markets as $market)
                    <tr wire:key="market-{{ $market->id }}">
                        <td class="px-4 py-3 font-medium">{{ $market->name }}</td>
                        <td class="px-4 py-3">{{ $market->game->name }}</td>
                        <td class="px-4 py-3 text-neutral-500">
                            {{ $market->opening_time ?: '—' }} – {{ $market->closing_time ?: '—' }}
                            @if ($market->result_time) · {{ __('Result') }} {{ $market->result_time }} @endif
                        </td>
                        <td class="px-4 py-3">
                            <flux:badge :color="$market->is_active ? 'lime' : 'zinc'">{{ $market->is_active ? __('Active') : __('Inactive') }}</flux:badge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <flux:button size="sm" variant="ghost" wire:click="edit({{ $market->id }})">{{ __('Edit') }}</flux:button>
                            <flux:button size="sm" variant="ghost" wire:click="toggle({{ $market->id }})">{{ $market->is_active ? __('Disable') : __('Enable') }}</flux:button>
                            <flux:button size="sm" variant="danger" wire:click="delete({{ $market->id }})" wire:confirm="Delete this market?">{{ __('Delete') }}</flux:button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-neutral-500">{{ __('No markets found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $markets->links() }}</div>
</div>