@extends('layouts.admin')

@section('title', 'Dashboard')

@use('App\Support\Format')

@section('content')
    @php
        $stats = [
            ['label' => 'Total supply', 'value' => Format::weight($totalSupply), 'tone' => 'bg-navy-700', 'href' => route('admin.supplies.index'), 'icon' => 'M3 7h11v9H3zM14 10h4l3 3v3h-7M7.5 19a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Zm10 0a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z'],
            ['label' => 'Total customers', 'value' => number_format($customerCount), 'tone' => 'bg-ember-500', 'href' => route('admin.customers.index'), 'icon' => 'M17 20v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1m18 0v-1a4 4 0 0 0-3-3.87M14 4.13a4 4 0 0 1 0 7.75M14 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z'],
            ['label' => 'Total current remaining', 'value' => Format::money($totalRemaining), 'tone' => 'bg-comb-500', 'icon' => 'M12 3v18m4-14H10a3 3 0 0 0 0 6h4a3 3 0 0 1 0 6H7'],
            ['label' => 'Total payments', 'value' => Format::money($totalPaid), 'tone' => 'bg-emerald-600', 'icon' => 'M2.5 8a2 2 0 0 1 2-2h15a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-15a2 2 0 0 1-2-2V8Zm9.5 6.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z'],
        ];
    @endphp

    <div data-animate>
        <p class="text-sm font-semibold text-navy-700/60">{{ now()->format('l, j F Y') }}</p>
        <h1 class="mt-1 font-display text-3xl font-extrabold text-navy-800 sm:text-4xl">Welcome back, {{ $admin->name }}</h1>
        <p class="mt-1 text-navy-700/70">Here is how Khan Chicken is doing today.</p>
    </div>

    <section class="mt-8 grid gap-5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Business summary">
        @foreach ($stats as $stat)
            @php
                $tag = isset($stat['href']) ? 'a' : 'article';
            @endphp
            <{{ $tag }} data-animate @isset($stat['href']) href="{{ $stat['href'] }}" @endisset
                @class(['block rounded-3xl bg-white p-6 shadow-sm ring-1 ring-navy-100', 'transition-shadow hover:shadow-md hover:ring-navy-300' => isset($stat['href'])])>
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-navy-700/70">{{ $stat['label'] }}</h2>
                    <span class="flex h-10 w-10 items-center justify-center rounded-2xl {{ $stat['tone'] }} text-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $stat['icon'] }}"/></svg>
                    </span>
                </div>
                <p class="mt-3 truncate font-display text-2xl font-bold text-navy-800" title="{{ $stat['value'] }}">{{ $stat['value'] }}</p>
            </{{ $tag }}>
        @endforeach
    </section>

    <section class="mt-8" aria-labelledby="today-supply-title">
        <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <h2 id="today-supply-title" class="font-display text-xl font-bold text-navy-800">Today's supply</h2>
                <span class="rounded-full bg-navy-100 px-3 py-1 text-xs font-semibold text-navy-700">{{ $todaySupplies->count() }}</span>
            </div>
            <a href="{{ route('admin.supplies.index') }}" class="text-sm font-semibold text-ember-600 hover:text-ember-500">All supplies</a>
        </div>

        @if ($todaySupplies->isEmpty())
            <div data-animate class="mt-4 rounded-3xl bg-white px-6 py-12 text-center shadow-sm ring-1 ring-navy-100">
                <p class="font-semibold text-navy-800">No supply added today yet</p>
                <p class="mt-1 text-sm text-navy-700/60">Supplies dated {{ today()->format('j M Y') }} will show here in the order they're added.</p>
                <a href="{{ route('admin.supplies.index') }}" class="btn-ghost mt-5 !py-2.5 text-sm">Go to Supply</a>
            </div>
        @else
            <div class="mt-4 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($todaySupplies as $supply)
                    @php
                        $left = max($supply->supply_weight - $supply->expired_weight - ($supply->items_sum_weight ?? 0), 0);
                        $givenOut = $supply->supply_weight > 0 ? round(($supply->supply_weight - $left) / $supply->supply_weight * 100) : 0;
                    @endphp
                    <a data-animate href="{{ route('admin.supplies.show', $supply) }}"
                       class="group block rounded-3xl bg-white p-5 shadow-sm ring-1 ring-navy-100 transition-shadow hover:shadow-md hover:ring-navy-300">
                        <div class="flex items-start gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-ember-500 font-display font-bold text-white">{{ $loop->iteration }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-navy-800">{{ $supply->driver_name }}</p>
                                <p class="truncate text-sm text-navy-700/60">{{ $supply->farmer_name }}</p>
                            </div>
                            <svg class="mt-2 h-5 w-5 shrink-0 text-navy-300 transition-colors group-hover:text-ember-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6"/></svg>
                        </div>

                        <dl class="mt-5 grid grid-cols-3 gap-3 rounded-2xl bg-navy-50 p-3 text-center">
                            <div class="min-w-0">
                                <dt class="text-xs text-navy-700/60">Weight</dt>
                                <dd class="truncate font-semibold text-navy-800">{{ Format::weight($supply->supply_weight) }}</dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="text-xs text-navy-700/60">Rate</dt>
                                <dd class="truncate font-semibold text-navy-800">{{ Format::money($supply->supply_rate) }}</dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="text-xs text-navy-700/60">Customers</dt>
                                <dd class="font-semibold text-navy-800">{{ $supply->items_count }}</dd>
                            </div>
                        </dl>

                        <div class="mt-4">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-navy-700/60">Given out</span>
                                <span @class(['font-semibold', 'text-emerald-600' => $left <= 0, 'text-navy-700' => $left > 0])>
                                    {{ $left <= 0 ? 'All given out' : Format::weight($left).' left' }}
                                </span>
                            </div>
                            <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-navy-100">
                                <div @class(['h-full rounded-full', 'bg-emerald-500' => $left <= 0, 'bg-ember-500' => $left > 0]) style="width: {{ $givenOut }}%"></div>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
@endsection
