<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="premium-shell min-h-screen antialiased text-[#dfe4ec]">
        <div class="flex min-h-svh flex-col items-center justify-center gap-6 p-6 md:p-10">
            <div class="premium-surface w-full max-w-md p-6 sm:p-8">
                <a href="{{ route('home') }}" class="mb-6 flex items-center gap-3" wire:navigate>
                    <span class="flex size-10 items-center justify-center rounded-xl border border-[#d4af62]/30 bg-gradient-to-br from-[#d4af62] to-[#9f702f] text-sm font-black text-[#101827]">MP</span>
                    <span class="font-semibold text-white">{{ config('app.name', 'Matka Platform') }}</span>
                </a>
                <div class="flex flex-col gap-6">
                    {{ $slot }}
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
