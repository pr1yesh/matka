@props([
    'sidebar' => false,
])

@if($sidebar)
    <flux:sidebar.brand name="Matka Platform" {{ $attributes }}>
        <x-slot name="logo" class="flex aspect-square size-9 items-center justify-center rounded-xl border border-[#d4af62]/30 bg-gradient-to-br from-[#d4af62] to-[#9f702f] text-[#101827] shadow-lg shadow-[#d4af62]/10">
            <span class="text-sm font-black tracking-tight">MP</span>
        </x-slot>
    </flux:sidebar.brand>
@else
    <flux:brand name="Matka Platform" {{ $attributes }}>
        <x-slot name="logo" class="flex aspect-square size-9 items-center justify-center rounded-xl border border-[#d4af62]/30 bg-gradient-to-br from-[#d4af62] to-[#9f702f] text-[#101827] shadow-lg shadow-[#d4af62]/10">
            <span class="text-sm font-black tracking-tight">MP</span>
        </x-slot>
    </flux:brand>
@endif
