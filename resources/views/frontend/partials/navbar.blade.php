@php
    $links = [
        ['label' => 'Our cuts', 'href' => '#cuts'],
        ['label' => 'Why Khan', 'href' => '#why'],
        ['label' => 'How it works', 'href' => '#how'],
        ['label' => 'App', 'href' => '#app'],
    ];
@endphp

<header data-navbar class="fixed inset-x-0 top-0 z-50 transition-all duration-300 [&.is-scrolled]:bg-white/85 [&.is-scrolled]:shadow-lg [&.is-scrolled]:shadow-navy-900/5 [&.is-scrolled]:backdrop-blur-md">
    <nav class="mx-auto flex max-w-7xl items-center justify-between px-5 py-3 lg:px-8">
        <a href="{{ route('home') }}" class="flex items-center gap-2" aria-label="Khan Chicken home">
            <img src="{{ asset('assets/images/logo.png') }}" alt="Khan Chicken" class="h-12 w-auto">
        </a>

        <ul class="hidden items-center gap-9 text-sm font-semibold text-navy-700 md:flex">
            @foreach ($links as $link)
                <li><a href="{{ $link['href'] }}" class="transition hover:text-ember-500">{{ $link['label'] }}</a></li>
            @endforeach
        </ul>

        <div class="hidden items-center gap-3 md:flex">
            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-ghost !py-2.5">Log out</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn-ghost !py-2.5">Log in</a>
            @endauth
            <a href="#cuts" class="btn-primary !py-3">Order now</a>
        </div>

        <button type="button" data-menu-toggle aria-expanded="false" aria-label="Open menu" class="rounded-full p-2 text-navy-700 md:hidden">
            <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
    </nav>

    <div data-mobile-menu class="hidden border-t border-navy-100 bg-white px-5 pb-6 md:hidden">
        <ul class="flex flex-col gap-1 py-3 font-semibold text-navy-700">
            @foreach ($links as $link)
                <li><a href="{{ $link['href'] }}" class="block rounded-lg px-3 py-2.5 hover:bg-navy-50">{{ $link['label'] }}</a></li>
            @endforeach
        </ul>
        @auth
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-ghost w-full justify-center">Log out</button>
            </form>
        @else
            <a href="{{ route('login') }}" class="btn-ghost w-full justify-center">Log in</a>
        @endauth
    </div>
</header>
