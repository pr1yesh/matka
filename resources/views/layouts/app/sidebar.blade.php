<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="premium-shell min-h-screen text-[#dfe4ec]">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-white/8 bg-[#0b111d]/95 backdrop-blur-xl">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Platform')" class="grid">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>

                    @if (auth()->user()->hasRole('Admin'))
                        <flux:sidebar.item icon="trophy" :href="route('games.index')" :current="request()->routeIs('games.*')" wire:navigate>
                            {{ __('Games') }}
                        </flux:sidebar.item>

                        <flux:sidebar.item icon="trophy" :href="route('markets.index')" :current="request()->routeIs('markets.*')" wire:navigate>
                            {{ __('Markets') }}
                        </flux:sidebar.item>

                        <flux:sidebar.item icon="banknotes" :href="route('wallet.transactions')" :current="request()->routeIs('wallet.transactions')" wire:navigate>
                            {{ __('Wallet transactions') }}
                        </flux:sidebar.item>

                        <flux:sidebar.item icon="chart-bar" :href="route('results.index')" :current="request()->routeIs('results.*')" wire:navigate>
                            {{ __('Results') }}
                        </flux:sidebar.item>

                        <flux:sidebar.item icon="chart-bar" :href="route('reports.index')" :current="request()->routeIs('reports.*')" wire:navigate>
                            {{ __('Reports') }}
                        </flux:sidebar.item>

                        <flux:sidebar.item icon="users" :href="route('admin.users')" :current="request()->routeIs('admin.users')" wire:navigate>
                            {{ __('Users') }}
                        </flux:sidebar.item>
                    @endif

                    <flux:sidebar.item icon="wallet" :href="route('wallet.index')" :current="request()->routeIs('wallet.index')" wire:navigate>
                        {{ __('Wallet') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="ticket" :href="route('bids.place')" :current="request()->routeIs('bids.place')" wire:navigate>
                        {{ __('Place bid') }}
                    </flux:sidebar.item>

                    @if (auth()->user()->hasRole('Admin'))
                        <flux:sidebar.item icon="ticket" :href="route('bids.index')" :current="request()->routeIs('bids.index')" wire:navigate>
                            {{ __('Bids') }}
                        </flux:sidebar.item>
                    @endif
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            <flux:sidebar.nav>
                <div class="mx-2 mb-3 rounded-xl border border-white/[0.07] bg-white/[0.025] p-3">
                    <div class="flex items-center gap-2 text-xs text-[#8d98aa]">
                        <span class="size-2 rounded-full bg-emerald-400 shadow-[0_0_12px_rgba(52,211,153,.7)]"></span>
                        {{ __('Platform operational') }}
                    </div>
                </div>
            </flux:sidebar.nav>

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
