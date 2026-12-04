@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    @php
        $stats = [
            ['label' => 'Customers', 'value' => number_format($customerCount), 'hint' => 'Total customers on record', 'tone' => 'bg-ember-500', 'icon' => 'M17 20v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1m11-12a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z'],
            ['label' => 'Remaining payments', 'value' => 'Rs '.number_format($totalRemaining), 'hint' => 'Owed across all customers', 'tone' => 'bg-comb-500', 'icon' => 'M12 3v18m4-14H10a3 3 0 0 0 0 6h4a3 3 0 0 1 0 6H7'],
            ['label' => 'New this month', 'value' => number_format($newThisMonth), 'hint' => 'Customers added since the 1st', 'tone' => 'bg-navy-700', 'icon' => 'M12 5v14m7-7H5'],
            ['label' => 'Admins', 'value' => $adminCount, 'hint' => 'Accounts with admin access', 'tone' => 'bg-navy-500', 'icon' => 'M12 3l7.5 3v5.25c0 4.5-3.1 8.4-7.5 9.75-4.4-1.35-7.5-5.25-7.5-9.75V6L12 3Z'],
        ];

        $steps = [
            ['title' => 'Admin account created', 'text' => 'You can log in to the admin panel.', 'done' => true],
            ['title' => 'Secure your password', 'text' => 'Replace the default password with your own.', 'done' => ! $usingDefaultPassword],
            ['title' => 'Add your first customer', 'text' => 'Save a customer with their remaining payment.', 'done' => $customerCount > 0],
        ];
    @endphp

    @if ($usingDefaultPassword)
        <div data-animate class="mb-6 flex flex-col gap-4 rounded-2xl border border-ember-300 bg-ember-300/20 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-3">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-ember-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                <div>
                    <p class="font-semibold text-navy-800">You are still using the default password</p>
                    <p class="text-sm text-navy-700/70">Anyone who knows it can get into the admin panel. Please change it now.</p>
                </div>
            </div>
            <a href="{{ route('admin.password.edit') }}" class="btn-primary shrink-0 justify-center !px-5 !py-2.5 text-sm">Change password</a>
        </div>
    @endif

    <div data-animate class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-semibold text-navy-700/60">{{ now()->format('l, j F Y') }}</p>
            <h1 class="mt-1 font-display text-3xl font-extrabold text-navy-800 sm:text-4xl">Welcome back, {{ $admin->name }}</h1>
            <p class="mt-1 text-navy-700/70">Here is what is happening at Khan Chicken.</p>
        </div>
        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn-ghost self-start bg-white !py-2.5 text-sm sm:self-auto">View website</a>
    </div>

    <section class="mt-8 grid gap-5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Overview">
        @foreach ($stats as $stat)
            <article data-animate class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-navy-100">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-navy-700/70">{{ $stat['label'] }}</h2>
                    <span class="flex h-10 w-10 items-center justify-center rounded-2xl {{ $stat['tone'] }} text-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $stat['icon'] }}"/></svg>
                    </span>
                </div>
                <p class="mt-4 truncate font-display text-3xl font-extrabold text-navy-800">{{ $stat['value'] ?? '—' }}</p>
                <p class="mt-1 text-sm text-navy-700/60">{{ $stat['hint'] }}</p>
            </article>
        @endforeach
    </section>

    <div class="mt-8 grid gap-5 lg:grid-cols-3">
        <section data-animate class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-navy-100 lg:col-span-2 sm:p-8">
            <h2 class="font-display text-xl font-bold text-navy-800">Set up your shop</h2>
            <p class="mt-1 text-sm text-navy-700/60">{{ collect($steps)->where('done', true)->count() }} of {{ count($steps) }} steps done</p>

            <div class="mt-4 h-2 overflow-hidden rounded-full bg-navy-50">
                <div class="h-full rounded-full bg-ember-500" style="width: {{ collect($steps)->where('done', true)->count() / count($steps) * 100 }}%"></div>
            </div>

            <ol class="mt-6 space-y-3">
                @foreach ($steps as $step)
                    <li class="flex items-start gap-4 rounded-2xl border border-navy-100 p-4">
                        @if ($step['done'])
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                            </span>
                        @else
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border-2 border-navy-100 text-sm font-bold text-navy-300">{{ $loop->iteration }}</span>
                        @endif
                        <div>
                            <p @class(['font-semibold', 'text-navy-800' => ! $step['done'], 'text-navy-700/50 line-through' => $step['done']])>{{ $step['title'] }}</p>
                            <p class="text-sm text-navy-700/60">{{ $step['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        <section data-animate class="self-start rounded-3xl bg-navy-800 p-6 text-white shadow-sm sm:p-8">
            <h2 class="font-display text-xl font-bold">Your account</h2>

            <div class="mt-6 flex items-center gap-4">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-ember-500 font-display text-2xl font-bold">
                    {{ strtoupper(substr($admin->name, 0, 1)) }}
                </span>
                <div class="min-w-0">
                    <p class="font-semibold">{{ $admin->name }}</p>
                    <p class="truncate text-sm text-navy-100/70">{{ $admin->email }}</p>
                </div>
            </div>

            <dl class="mt-6 space-y-3 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-navy-100/70">Role</dt>
                    <dd><span class="rounded-full bg-ember-500 px-2.5 py-0.5 text-xs font-bold">Admin</span></dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-navy-100/70">Member since</dt>
                    <dd class="font-medium">{{ $admin->created_at?->format('j M Y') }}</dd>
                </div>
            </dl>

            <a href="{{ route('admin.password.edit') }}" class="mt-8 flex w-full items-center justify-center rounded-full border-2 border-white/20 px-5 py-2.5 text-sm font-semibold transition-colors hover:border-white">
                Change password
            </a>
        </section>
    </div>
@endsection
