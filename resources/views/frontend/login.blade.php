@extends('layouts.app')

@section('title', 'Admin login | Khan Chicken')

@push('scripts')
    @vite('resources/js/login.js')
@endpush

@section('content')
    <main class="grid min-h-screen lg:grid-cols-2">
        <aside class="grain relative hidden overflow-hidden bg-navy-800 lg:block">
            <div class="pointer-events-none absolute -left-24 top-1/3 h-96 w-96 rounded-full bg-ember-500/25 blur-3xl"></div>
            <canvas data-login-canvas data-logo="{{ asset('assets/images/logo.png') }}" class="absolute inset-0 h-full w-full" aria-hidden="true"></canvas>

            <div class="relative z-10 flex h-full flex-col justify-between p-12 text-white">
                <a href="{{ route('home') }}" class="inline-flex w-fit rounded-2xl bg-white p-3">
                    <img src="{{ asset('assets/images/logo.png') }}" alt="Khan Chicken" class="h-12 w-auto">
                </a>

                <div data-login-intro>
                    <h2 class="max-w-md font-display text-5xl font-extrabold leading-tight">Run the shop from one place.</h2>
                    <p class="mt-4 max-w-sm text-navy-100/80">Manage products, orders and customers in the Khan Chicken admin panel.</p>
                </div>
            </div>
        </aside>

        <section class="flex items-center justify-center px-5 py-12 sm:px-10">
            <div data-login-card class="w-full max-w-md">
                <a href="{{ route('home') }}" class="lg:hidden">
                    <img src="{{ asset('assets/images/logo.png') }}" alt="Khan Chicken" class="h-14 w-auto">
                </a>

                <p class="mt-8 inline-flex rounded-full bg-navy-700 px-3 py-1 text-xs font-bold uppercase tracking-widest text-white lg:mt-0">Admin panel</p>
                <h1 class="mt-4 font-display text-4xl font-extrabold text-navy-800">Welcome back</h1>
                <p class="mt-2 text-navy-700/70">Log in with your admin account to continue.</p>

                @if (session('success'))
                    <div role="status" class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
                @endif

                @if (session('error'))
                    <div role="alert" class="mt-6 rounded-2xl border border-comb-500/30 bg-comb-500/10 px-4 py-3 text-sm font-medium text-comb-500">{{ session('error') }}</div>
                @endif

                <div data-login-alert role="alert" class="mt-6 hidden rounded-2xl border border-comb-500/30 bg-comb-500/10 px-4 py-3 text-sm font-medium text-comb-500"></div>

                <form data-login-form action="{{ route('login.submit') }}" method="POST" class="mt-6 space-y-5" novalidate>
                    @csrf

                    <div data-field>
                        <label for="email" class="text-sm font-semibold text-navy-800">Email</label>
                        <input id="email" name="email" type="email" autocomplete="email" required
                               class="mt-2 w-full rounded-2xl border border-navy-100 bg-white px-4 py-3.5 text-navy-800 outline-none transition placeholder:text-navy-300 focus:border-ember-500 focus:ring-4 focus:ring-ember-300/40"
                               placeholder="you@example.com">
                        <p data-error="email" class="mt-1.5 hidden text-sm text-comb-500"></p>
                    </div>

                    <div data-field>
                        <label for="password" class="text-sm font-semibold text-navy-800">Password</label>
                        <div class="relative mt-2">
                            <input id="password" name="password" type="password" autocomplete="current-password" required
                                   class="w-full rounded-2xl border border-navy-100 bg-white px-4 py-3.5 pr-20 text-navy-800 outline-none transition placeholder:text-navy-300 focus:border-ember-500 focus:ring-4 focus:ring-ember-300/40"
                                   placeholder="At least 8 characters">
                            <button type="button" data-toggle-password class="absolute inset-y-0 right-3 my-auto h-fit rounded-lg px-2 py-1 text-xs font-bold text-navy-500 hover:text-ember-600">Show</button>
                        </div>
                        <p data-error="password" class="mt-1.5 hidden text-sm text-comb-500"></p>
                    </div>

                    <label data-field class="flex items-center gap-2 text-sm text-navy-700">
                        <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded accent-ember-500">
                        Keep me logged in
                    </label>

                    <button data-field type="submit" class="btn-primary w-full justify-center disabled:cursor-wait disabled:opacity-70">
                        <span data-submit-label>Log in</span>
                    </button>
                </form>

                <p class="mt-8 text-center text-sm text-navy-700/70">
                    <a href="{{ route('home') }}" class="font-semibold text-navy-700 hover:text-ember-600">&larr; Back to home</a>
                </p>
            </div>
        </section>
    </main>
@endsection
