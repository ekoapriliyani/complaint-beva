<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-white dark:bg-zinc-800">
    <flux:sidebar sticky collapsible="mobile"
        class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">

        <flux:sidebar.header>
            <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
            <flux:sidebar.collapse class="lg:hidden" />
        </flux:sidebar.header>

        <flux:sidebar.nav>
            <flux:sidebar.group :heading="__('Menu Utama')" class="grid">
                <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')"
                    wire:navigate>
                    {{ __('Dashboard') }}
                </flux:sidebar.item>

                <flux:sidebar.item icon="tv" :href="route('dashboard.tv')" target="_blank" rel="noopener noreferrer">
                    {{ __('Dashboard Mode TV') }}
                </flux:sidebar.item>
            </flux:sidebar.group>

            <flux:sidebar.group :heading="__('Complaint Handling')" class="grid">
                @if (auth()->user()->canAccess('complaints.view'))
                    <flux:sidebar.item icon="clipboard-document-list" :href="route('complaints.index')"
                        :current="request()->routeIs('complaints.index') || request()->routeIs('complaints.show')"
                        wire:navigate>
                        {{ __('Daftar Keluhan') }}
                    </flux:sidebar.item>
                @endif

                @if (auth()->user()->canAccess('complaints.create'))
                    <flux:sidebar.item icon="plus-circle" :href="route('complaints.create')"
                        :current="request()->routeIs('complaints.create')" wire:navigate>
                        {{ __('Input Keluhan Baru') }}
                    </flux:sidebar.item>
                @endif
            </flux:sidebar.group>

            @if (auth()->user()->canAccess('users.manage') || auth()->user()->canAccess('departments.manage'))
                <flux:sidebar.group :heading="__('Administrasi')" class="grid">
                    @if (auth()->user()->canAccess('users.manage'))
                        <flux:sidebar.item icon="users" :href="route('users.index')"
                            :current="request()->routeIs('users.*')" wire:navigate>
                            {{ __('Manajemen User') }}
                        </flux:sidebar.item>
                    @endif

                    @if (auth()->user()->canAccess('departments.manage'))
                        <flux:sidebar.item icon="building-office" :href="route('departments.index')"
                            :current="request()->routeIs('departments.*')" wire:navigate>
                            {{ __('Departemen & Hak Akses') }}
                        </flux:sidebar.item>
                    @endif

                    <flux:sidebar.item icon="bell-alert" :href="route('notifications.settings.index')"
                        :current="request()->routeIs('notifications.settings.*')" wire:navigate>
                        {{ __('Pengaturan Notifikasi') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>
            @endif
        </flux:sidebar.nav>

        <flux:spacer />

        <!-- Info Departemen User Login -->
        <div
            class="mx-2 mb-2 rounded-lg border border-zinc-200 bg-zinc-100 px-3 py-2 dark:border-zinc-700 dark:bg-zinc-800/80">
            <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Departemen Aktif</div>
            <div class="text-xs font-semibold uppercase text-zinc-800 dark:text-zinc-200">
                {{ auth()->user()->departmentInfo?->name ?? str_replace('_', ' ', auth()->user()->department) }}
            </div>
            @if (auth()->user()->position)
                <div class="truncate text-[11px] text-zinc-500">{{ auth()->user()->position }}</div>
            @endif
        </div>

        <!-- Toggle Tema (Light / Dark / System) -->
        <div class="mx-2 mb-2">
            <flux:radio.group x-data variant="segmented" x-model="$flux.appearance" size="sm" class="w-full">
                <flux:radio value="light" icon="sun">Light</flux:radio>
                <flux:radio value="dark" icon="moon">Dark</flux:radio>
                <flux:radio value="system" icon="computer-desktop" aria-label="System Theme" />
            </flux:radio.group>
        </div>

        <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
    </flux:sidebar>

    <!-- Mobile User Menu -->
    <flux:header class="lg:hidden">
        <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

        <flux:spacer />

        <!-- Toggle Tema Cepat (Mobile) -->
        <flux:button x-data x-on:click="$flux.dark = ! $flux.dark" variant="subtle" size="sm" class="me-1"
            aria-label="Toggle Dark Mode">
            <flux:icon.sun x-show="$flux.dark" x-cloak class="size-4" />
            <flux:icon.moon x-show="! $flux.dark" class="size-4" />
        </flux:button>

        <flux:dropdown position="top" align="end">
            <flux:profile :initials="auth()->user()->initials()" icon-trailing="chevron-down" />

            <flux:menu>
                <flux:menu.radio.group>
                    <div class="p-0 text-sm font-normal">
                        <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                            <flux:avatar :name="auth()->user()->name" :initials="auth()->user()->initials()" />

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
                    <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle"
                        class="w-full cursor-pointer" data-test="logout-button">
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
