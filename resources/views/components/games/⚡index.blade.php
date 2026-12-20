<?php

use App\Models\Game;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Games')] class extends Component
{
    use WithPagination;

    public string $name = '';

    public ?string $openingTime = null;

    public ?string $closingTime = null;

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

    public function edit(Game $game): void
    {
        $this->editingId = $game->id;
        $this->name = $game->name;
        $this->openingTime = $game->opening_time ? substr($game->opening_time, 0, 5) : null;
        $this->closingTime = $game->closing_time ? substr($game->closing_time, 0, 5) : null;
        $this->isActive = $game->is_active;
        $this->sortOrder = $game->sort_order;
        $this->showForm = true;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'openingTime' => ['nullable', 'date_format:H:i'],
            'closingTime' => ['nullable', 'date_format:H:i'],
            'isActive' => ['boolean'],
            'sortOrder' => ['integer', 'min:0'],
        ]);

        $slug = Str::slug($validated['name']);
        $slug = $this->uniqueSlug($slug);

        $data = [
            'name' => $validated['name'],
            'slug' => $slug,
            'opening_time' => $validated['openingTime'],
            'closing_time' => $validated['closingTime'],
            'is_active' => $validated['isActive'],
            'sort_order' => $validated['sortOrder'],
        ];

        if ($this->editingId) {
            Game::findOrFail($this->editingId)->update($data);
        } else {
            Game::create($data);
        }

        $this->resetForm();
    }

    public function toggle(Game $game): void
    {
        $game->update(['is_active' => ! $game->is_active]);
    }

    public function delete(Game $game): void
    {
        $game->delete();
    }

    private function uniqueSlug(string $slug): string
    {
        $base = $slug;
        $number = 2;

        while (Game::where('slug', $slug)
            ->when($this->editingId, fn ($query) => $query->whereKeyNot($this->editingId))
            ->exists()) {
            $slug = $base.'-'.$number;
            $number++;
        }

        return $slug;
    }

    private function resetForm(): void
    {
        $this->reset(['name', 'openingTime', 'closingTime', 'isActive', 'sortOrder', 'editingId', 'showForm']);
        $this->isActive = true;
        $this->sortOrder = 0;
    }

    public function with(): array
    {
        return [
            'games' => Game::query()
                ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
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
            <flux:heading size="xl">{{ __('Games') }}</flux:heading>
            <flux:subheading>{{ __('Manage Matka games and schedules.') }}</flux:subheading>
        </div>
        <flux:button variant="primary" wire:click="openCreateForm">{{ __('Add game') }}</flux:button>
    </div>

    @if ($showForm)
        <form wire:submit="save" class="grid gap-4 rounded-xl border border-neutral-200 p-5 dark:border-neutral-700 md:grid-cols-2">
            <flux:input wire:model="name" :label="__('Name')" placeholder="Main Bazaar" required />
            <flux:input wire:model="sortOrder" :label="__('Sort order')" type="number" min="0" />
            <flux:input wire:model="openingTime" :label="__('Opening time')" type="time" />
            <flux:input wire:model="closingTime" :label="__('Closing time')" type="time" />
            <flux:checkbox wire:model="isActive" :label="__('Active')" />

            <div class="flex items-end gap-3 md:col-span-2">
                <flux:button variant="primary" type="submit">{{ $editingId ? __('Update game') : __('Create game') }}</flux:button>
                <flux:button variant="ghost" type="button" wire:click="$set('showForm', false)">{{ __('Cancel') }}</flux:button>
            </div>
        </form>
    @endif

    <div class="flex justify-end">
        <flux:input wire:model.live.debounce.300ms="search" :label="__('Search')" placeholder="Search games" class="w-full max-w-xs" />
    </div>

    <div class="overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
        <table class="w-full text-sm">
            <thead class="bg-neutral-50 text-left dark:bg-neutral-900">
                <tr>
                    <th class="px-4 py-3">{{ __('Name') }}</th>
                    <th class="px-4 py-3">{{ __('Schedule') }}</th>
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                @forelse ($games as $game)
                    <tr wire:key="game-{{ $game->id }}">
                        <td class="px-4 py-3 font-medium">{{ $game->name }}</td>
                        <td class="px-4 py-3 text-neutral-500">
                            {{ $game->opening_time ?: '—' }} – {{ $game->closing_time ?: '—' }}
                        </td>
                        <td class="px-4 py-3">
                            <flux:badge :color="$game->is_active ? 'lime' : 'zinc'">{{ $game->is_active ? __('Active') : __('Inactive') }}</flux:badge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <flux:button size="sm" variant="ghost" wire:click="edit({{ $game->id }})">{{ __('Edit') }}</flux:button>
                            <flux:button size="sm" variant="ghost" wire:click="toggle({{ $game->id }})">{{ $game->is_active ? __('Disable') : __('Enable') }}</flux:button>
                            <flux:button size="sm" variant="danger" wire:click="delete({{ $game->id }})" wire:confirm="Delete this game?">{{ __('Delete') }}</flux:button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-neutral-500">{{ __('No games found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $games->links() }}</div>
</div>