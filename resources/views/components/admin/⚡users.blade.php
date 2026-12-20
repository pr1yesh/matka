<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

new #[Title('Users')] class extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        abort_unless(Auth::user()?->hasRole('Admin'), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function setRole(User $user, string $roleName): void
    {
        if (! in_array($roleName, ['Admin', 'User'], true)) {
            return;
        }

        $role = Role::findOrCreate($roleName);
        $user->syncRoles([$role]);
    }

    public function with(): array
    {
        return [
            'users' => User::query()
                ->with('roles')
                ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%')->orWhere('email', 'like', '%'.$this->search.'%'))
                ->latest()
                ->paginate(15),
        ];
    }
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-4 sm:p-6">
    <div>
        <flux:heading size="xl">{{ __('Users') }}</flux:heading>
        <flux:subheading>{{ __('Manage user roles and account access.') }}</flux:subheading>
    </div>

    <div class="flex justify-end">
        <flux:input wire:model.live.debounce.300ms="search" :label="__('Search')" placeholder="Name or email" class="w-full max-w-xs" />
    </div>

    <div class="overflow-x-auto rounded-xl border border-neutral-200 dark:border-neutral-700">
        <table class="w-full min-w-[600px] text-sm">
            <thead class="bg-neutral-50 text-left dark:bg-neutral-900"><tr><th class="px-4 py-3">{{ __('User') }}</th><th class="px-4 py-3">{{ __('Email') }}</th><th class="px-4 py-3">{{ __('Role') }}</th><th class="px-4 py-3 text-right">{{ __('Action') }}</th></tr></thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                @forelse ($users as $user)
                    <tr wire:key="admin-user-{{ $user->id }}">
                        <td class="px-4 py-3 font-medium">{{ $user->name }}</td>
                        <td class="px-4 py-3 text-neutral-500">{{ $user->email }}</td>
                        <td class="px-4 py-3">{{ $user->roles->pluck('name')->join(', ') ?: '—' }}</td>
                        <td class="px-4 py-3 text-right">
                            <select wire:change="setRole({{ $user->id }}, $event.target.value)" class="rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-900">
                                <option value="User" @selected($user->hasRole('User'))>{{ __('User') }}</option>
                                <option value="Admin" @selected($user->hasRole('Admin'))>{{ __('Admin') }}</option>
                            </select>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-neutral-500">{{ __('No users found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $users->links() }}</div>
</div>