@php
    $menu = [
        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'icon' => 'M3 12 12 4l9 8M5 10v10h5v-6h4v6h5V10'],
        ['label' => 'Customers', 'route' => 'admin.customers.index', 'active' => 'admin.customers.*', 'icon' => 'M17 20v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1m18 0v-1a4 4 0 0 0-3-3.87M14 4.13a4 4 0 0 1 0 7.75M14 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z'],
        ['label' => 'Supply', 'route' => 'admin.supplies.index', 'active' => 'admin.supplies.*', 'icon' => 'M3 7h11v9H3zM14 10h4l3 3v3h-7M7.5 19a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Zm10 0a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z'],
        ['label' => 'Analytics', 'route' => 'admin.analytics', 'active' => 'admin.analytics', 'icon' => 'M4 20h16M7 16v-5m5 5V8m5 8v-9'],
    ];
    $admin = auth()->user();
@endphp

<header class="sticky top-0 z-40 bg-navy-800 text-white shadow-lg shadow-navy-900/20">
    <div class="mx-auto flex h-16 max-w-7xl items-center gap-6 px-5 lg:px-8">
        <a href="{{ route('admin.dashboard') }}" class="flex shrink-0 items-center gap-3">
            <span class="rounded-xl bg-white p-1.5">
                <img src="{{ asset('assets/images/logo.png') }}" alt="Khan Chicken" class="h-7 w-auto">
            </span>
            <span class="hidden font-display text-lg font-bold sm:inline">Admin</span>
        </a>

        <nav class="hidden flex-1 items-center gap-1 md:flex" aria-label="Admin">
            @foreach ($menu as $item)
                <a href="{{ route($item['route']) }}"
                   @class([
                       'flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition-colors',
                       'bg-ember-500 text-white' => request()->routeIs($item['active']),
                       'text-navy-100 hover:bg-white/10 hover:text-white' => ! request()->routeIs($item['active']),
                   ])
                   @if (request()->routeIs($item['active'])) aria-current="page" @endif>
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/></svg>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="ml-auto flex items-center gap-2">
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="hidden items-center gap-1.5 rounded-full px-3 py-2 text-sm font-semibold text-navy-100 transition-colors hover:bg-white/10 hover:text-white lg:flex">
                View site
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 4h6v6m0-6L10 14M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>
            </a>

            <div class="relative" data-dropdown>
                <button type="button" data-dropdown-toggle aria-expanded="false" aria-haspopup="true"
                        class="flex items-center gap-2 rounded-full py-1 pl-1 pr-3 transition-colors hover:bg-white/10">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-ember-500 font-display font-bold">
                        {{ strtoupper(substr($admin->name, 0, 1)) }}
                    </span>
                    <span class="hidden text-sm font-semibold sm:inline">{{ $admin->name }}</span>
                    <svg class="h-4 w-4 text-navy-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                </button>

                <div data-dropdown-menu class="absolute right-0 mt-2 hidden w-64 overflow-hidden rounded-2xl bg-white text-navy-800 shadow-2xl ring-1 ring-navy-100">
                    <div class="border-b border-navy-100 px-4 py-3">
                        <p class="font-semibold">{{ $admin->name }}</p>
                        <p class="truncate text-sm text-navy-700/60">{{ $admin->email }}</p>
                    </div>
                    <a href="{{ route('admin.password.edit') }}" class="flex items-center gap-2 px-4 py-3 text-sm font-medium hover:bg-navy-50">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 0 0-8 0v4m-2 0h12a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1v-8a1 1 0 0 1 1-1Z"/></svg>
                        Change password
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2 px-4 py-3 text-left text-sm font-medium text-comb-500 hover:bg-comb-500/5">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17l5-5-5-5m5 5H9m4 9H5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h8"/></svg>
                            Log out
                        </button>
                    </form>
                </div>
            </div>

            <button type="button" data-admin-menu-toggle aria-expanded="false" aria-label="Open menu" class="rounded-full p-2 hover:bg-white/10 md:hidden">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </div>

    <nav data-admin-menu class="hidden border-t border-white/10 px-5 pb-4 pt-2 md:hidden" aria-label="Admin mobile">
        @foreach ($menu as $item)
            <a href="{{ route($item['route']) }}" @class([
                'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold',
                'bg-ember-500' => request()->routeIs($item['active']),
                'text-navy-100 hover:bg-white/10' => ! request()->routeIs($item['active']),
            ])>
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/></svg>
                {{ $item['label'] }}
            </a>
        @endforeach
        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="mt-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-navy-100 hover:bg-white/10">View site</a>
    </nav>
</header>
