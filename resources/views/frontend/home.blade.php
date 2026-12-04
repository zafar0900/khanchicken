@extends('layouts.app')

@section('title', 'Khan Chicken | Fresh chicken, cut your way')

@push('scripts')
    @vite('resources/js/home.js')
@endpush

@section('content')
    @include('frontend.partials.navbar')

    @php
        $tones = [
            'ember' => 'bg-ember-500 text-white',
            'navy' => 'bg-navy-700 text-white',
            'comb' => 'bg-comb-500 text-white',
        ];
    @endphp

    <main>
        {{-- Hero --}}
        <section data-hero class="grain relative overflow-hidden pt-28 lg:min-h-screen lg:pt-0">
            <div class="pointer-events-none absolute -right-40 -top-40 h-[36rem] w-[36rem] rounded-full bg-ember-300/40 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-52 -left-40 h-[30rem] w-[30rem] rounded-full bg-navy-100 blur-3xl"></div>

            <div class="relative mx-auto grid max-w-7xl items-center gap-6 px-5 lg:min-h-screen lg:grid-cols-2 lg:px-8">
                <div class="relative z-10 py-8">
                    <p data-hero-fade class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-1.5 text-xs font-bold uppercase tracking-[0.2em] text-ember-600 shadow-sm">
                        <span class="h-2 w-2 animate-pulse rounded-full bg-comb-500"></span>
                        Fresh &middot; Halal &middot; Daily
                    </p>

                    <h1 data-hero-title class="mt-6 font-display text-5xl font-extrabold leading-[1.02] tracking-tight text-navy-800 sm:text-6xl xl:text-7xl">
                        Fresh chicken, cut the way you like it.
                    </h1>

                    <p data-hero-fade class="mt-6 max-w-lg text-lg leading-relaxed text-navy-700/80">
                        Khan Chicken brings farm fresh, hygienically processed chicken from our shop to your kitchen. Pick your cut, place your order, and we prepare it the same day.
                    </p>

                    <div data-hero-fade class="mt-9 flex flex-wrap gap-4">
                        <a href="#cuts" class="btn-primary">
                            Order now
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
                        </a>
                        <a href="#how" class="btn-ghost">How it works</a>
                    </div>

                    <ul class="mt-10 flex flex-wrap gap-3 text-sm font-semibold text-navy-700">
                        <li data-hero-badge class="rounded-2xl bg-white px-4 py-2.5 shadow-sm">100% Halal</li>
                        <li data-hero-badge class="rounded-2xl bg-white px-4 py-2.5 shadow-sm">Same-day delivery</li>
                        <li data-hero-badge class="rounded-2xl bg-white px-4 py-2.5 shadow-sm">Hygienic cutting</li>
                    </ul>
                </div>

                <div class="relative h-[24rem] sm:h-[30rem] lg:h-[40rem]">
                    <canvas data-hero-canvas data-logo="{{ asset('assets/images/logo.png') }}" class="absolute inset-0 h-full w-full" aria-hidden="true"></canvas>
                </div>
            </div>
        </section>

        {{-- Marquee --}}
        <div class="overflow-hidden border-y border-navy-800 bg-navy-800 py-5 text-white">
            <div data-marquee class="flex w-max gap-10 whitespace-nowrap font-display text-2xl font-bold sm:text-3xl">
                @for ($i = 0; $i < 2; $i++)
                    @foreach (['Farm fresh', 'Halal certified', 'Cut to order', 'Never frozen', 'Same-day delivery', 'Hygienically packed'] as $word)
                        <span class="flex items-center gap-10">{{ $word }} <span class="text-ember-500">&#10022;</span></span>
                    @endforeach
                @endfor
            </div>
        </div>

        {{-- Cuts --}}
        <section id="cuts" class="mx-auto max-w-7xl px-5 py-24 lg:px-8 lg:py-32">
            <div class="flex flex-col justify-between gap-6 md:flex-row md:items-end">
                <div>
                    <p class="text-sm font-bold uppercase tracking-[0.2em] text-ember-600">Our cuts</p>
                    <h2 data-split class="mt-3 max-w-xl font-display text-4xl font-extrabold leading-tight text-navy-800 sm:text-5xl">Everything your kitchen needs</h2>
                </div>
                <p data-reveal class="max-w-sm text-navy-700/75">Every piece is cleaned, cut and packed on the day of your order. Tell us how you want it and we will handle the rest.</p>
            </div>

            <div class="mt-14 grid gap-6 [perspective:1200px] sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($cuts as $index => $cut)
                    <article data-reveal class="tilt-card group relative overflow-hidden rounded-3xl bg-white p-8 shadow-xl shadow-navy-900/5 ring-1 ring-navy-100">
                        <span class="absolute -right-10 -top-10 h-40 w-40 rounded-full {{ $tones[$cut['tone']] }} opacity-10 transition duration-500 group-hover:scale-150"></span>
                        <span class="font-display text-6xl font-extrabold text-navy-100">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <h3 class="mt-6 font-display text-2xl font-bold text-navy-800">{{ $cut['name'] }}</h3>
                        <p class="mt-2 text-navy-700/70">{{ $cut['note'] }}</p>
                        <span class="mt-6 inline-block rounded-full px-3 py-1 text-xs font-bold {{ $tones[$cut['tone']] }}">{{ $cut['tag'] }}</span>
                    </article>
                @endforeach
            </div>
        </section>

        {{-- Why --}}
        <section id="why" class="grain relative overflow-hidden bg-navy-800 py-24 text-white lg:py-32">
            <div class="pointer-events-none absolute right-0 top-0 h-96 w-96 rounded-full bg-ember-500/20 blur-3xl"></div>

            <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                <p class="text-sm font-bold uppercase tracking-[0.2em] text-ember-400">Why Khan</p>
                <h2 data-split class="mt-3 max-w-2xl font-display text-4xl font-extrabold leading-tight sm:text-5xl">Quality you can see, taste you can trust</h2>

                <div class="mt-16 grid gap-6 md:grid-cols-3">
                    @foreach ([
                        ['title' => 'Fresh every morning', 'text' => 'We source healthy birds daily, so nothing sits in a freezer waiting for you.', 'icon' => 'M12 3v2m0 14v2m9-9h-2M5 12H3m15.4-6.4-1.4 1.4M7 17l-1.4 1.4m12.8 0L17 17M7 7 5.6 5.6M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z'],
                        ['title' => 'Halal and hygienic', 'text' => 'Slaughtered the halal way and processed in a clean, inspected space.', 'icon' => 'M9 12.75 11.25 15 15 9.75M12 3l7.5 3v5.25c0 4.5-3.1 8.4-7.5 9.75-4.4-1.35-7.5-5.25-7.5-9.75V6L12 3Z'],
                        ['title' => 'Cut to your order', 'text' => 'Karahi, boneless, qeema or whole. We cut it exactly how you cook it.', 'icon' => 'M14.1 9.9 20 4m-5.9 5.9-4.2 4.2m4.2-4.2L4 4m10.1 5.9 2.9 2.9M9.9 14.1 4 20m5.9-5.9-2.9-2.9'],
                    ] as $feature)
                        <div data-reveal class="rounded-3xl border border-white/10 bg-white/5 p-8 backdrop-blur transition-colors hover:border-ember-500/60 hover:bg-white/10">
                            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-ember-500">
                                <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $feature['icon'] }}"/></svg>
                            </span>
                            <h3 class="mt-6 font-display text-2xl font-bold">{{ $feature['title'] }}</h3>
                            <p class="mt-3 leading-relaxed text-navy-100/75">{{ $feature['text'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- How it works --}}
        <section id="how" data-steps class="mx-auto max-w-7xl px-5 py-24 lg:px-8 lg:py-32">
            <p class="text-center text-sm font-bold uppercase tracking-[0.2em] text-ember-600">How it works</p>
            <h2 data-split class="mx-auto mt-3 max-w-2xl text-center font-display text-4xl font-extrabold leading-tight text-navy-800 sm:text-5xl">From our shop to your plate in three steps</h2>

            <div class="relative mt-20">
                <div class="absolute left-[16%] right-[16%] top-8 hidden h-1 rounded-full bg-navy-100 md:block">
                    <div data-step-line class="h-full rounded-full bg-ember-500"></div>
                </div>

                <ol class="relative grid gap-12 md:grid-cols-3">
                    @foreach ([
                        ['title' => 'Choose your cut', 'text' => 'Browse our cuts and pick the weight you need.'],
                        ['title' => 'Place your order', 'text' => 'Check out in a minute and choose a delivery time.'],
                        ['title' => 'Get it fresh', 'text' => 'We cut, pack and deliver it the same day.'],
                    ] as $step)
                        <li data-reveal class="text-center">
                            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-navy-700 font-display text-2xl font-extrabold text-white ring-8 ring-cream">{{ $loop->iteration }}</span>
                            <h3 class="mt-6 font-display text-2xl font-bold text-navy-800">{{ $step['title'] }}</h3>
                            <p class="mx-auto mt-2 max-w-xs text-navy-700/70">{{ $step['text'] }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- App teaser --}}
        <section id="app" data-app class="px-5 pb-24 lg:px-8 lg:pb-32">
            <div class="grain relative mx-auto grid max-w-7xl items-center gap-10 overflow-hidden rounded-[2.5rem] bg-ember-500 px-8 py-14 text-white sm:px-14 lg:grid-cols-2 lg:py-0">
                <div class="relative z-10 lg:py-20">
                    <p class="text-sm font-bold uppercase tracking-[0.2em] text-navy-800">Coming soon</p>
                    <h2 data-split class="mt-3 font-display text-4xl font-extrabold leading-tight sm:text-5xl">Khan Chicken in your pocket</h2>
                    <p data-reveal class="mt-5 max-w-md text-lg text-white/90">Our mobile app is on the way. Reorder your favourites, track deliveries and get member offers with a single tap.</p>
                    <div data-reveal class="mt-8 flex flex-wrap gap-3">
                        <span class="rounded-2xl bg-navy-800 px-5 py-3 text-sm font-semibold">Android &middot; soon</span>
                        <span class="rounded-2xl bg-navy-800 px-5 py-3 text-sm font-semibold">iOS &middot; soon</span>
                    </div>
                </div>

                <div class="relative flex justify-center lg:h-full lg:items-end">
                    <div data-app-phone class="w-60 rounded-[2.5rem] border-[10px] border-navy-900 bg-cream p-4 shadow-2xl lg:-mb-10">
                        <div class="mx-auto h-1.5 w-16 rounded-full bg-navy-900/20"></div>
                        <img src="{{ asset('assets/images/logo.png') }}" alt="" class="mx-auto mt-6 h-16 w-auto">
                        <div class="mt-6 space-y-3">
                            @foreach (array_slice($cuts, 0, 3) as $cut)
                                <div class="flex items-center justify-between rounded-2xl bg-white p-3 shadow-sm">
                                    <span class="text-sm font-semibold text-navy-800">{{ $cut['name'] }}</span>
                                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-ember-500 text-lg font-bold text-white">+</span>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-5 rounded-2xl bg-navy-700 py-3 text-center text-sm font-semibold text-white">Checkout</div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    @include('frontend.partials.footer')
@endsection
