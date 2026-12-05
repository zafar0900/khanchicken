@extends('layouts.admin')

@section('title', 'Analytics')

@push('scripts')
    @vite('resources/js/admin-analytics.js')
@endpush

@section('content')
    @php
        $fieldClass = 'rounded-2xl border border-navy-100 bg-white py-3 text-sm text-navy-800 outline-none transition focus:border-ember-500 focus:ring-4 focus:ring-ember-300/40';
        $stats = [
            ['key' => 'weight', 'label' => 'Supply weight', 'tone' => 'text-navy-800'],
            ['key' => 'supply_amount', 'label' => 'Total supply amount', 'tone' => 'text-navy-800'],
            ['key' => 'expired', 'label' => 'Expired', 'tone' => 'text-comb-500', 'sub' => 'expired_amount'],
            ['key' => 'less', 'label' => 'Total less', 'tone' => 'text-ember-600'],
            ['key' => 'sales', 'label' => 'Sales', 'tone' => 'text-navy-800'],
            ['key' => 'paid', 'label' => 'Payments received', 'tone' => 'text-emerald-600'],
            ['key' => 'remaining', 'label' => 'Current remaining', 'tone' => 'text-comb-500'],
            ['key' => 'total_remaining', 'label' => 'Total remaining', 'tone' => 'text-comb-500'],
        ];
    @endphp

    <div data-animate class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="font-display text-3xl font-extrabold text-navy-800">Analytics</h1>
            <p class="mt-1 text-sm text-navy-700/60">Supply, sales and payments for <span data-period class="font-semibold text-navy-800">{{ $analytics['period'] }}</span></p>
        </div>

        <form data-analytics-filters action="{{ route('admin.analytics') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="relative sm:w-40">
                <label for="range" class="sr-only">Period</label>
                <select id="range" name="range" class="{{ $fieldClass }} w-full cursor-pointer appearance-none pl-4 pr-10 font-semibold">
                    @foreach ($ranges as $value => $label)
                        <option value="{{ $value }}" @selected($analytics['range'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <svg class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-navy-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
            </div>
            <label class="relative">
                <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-xs font-semibold uppercase text-navy-700/60">From</span>
                <input name="from" type="date" value="{{ $analytics['from'] }}" aria-label="From date" class="{{ $fieldClass }} w-full cursor-pointer pl-14 pr-3">
            </label>
            <label class="relative">
                <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-xs font-semibold uppercase text-navy-700/60">To</span>
                <input name="to" type="date" value="{{ $analytics['to'] }}" aria-label="To date" class="{{ $fieldClass }} w-full cursor-pointer pl-10 pr-3">
            </label>
            <noscript><button class="btn-primary !py-3 text-sm">Apply</button></noscript>
        </form>
    </div>
    <p data-filter-error role="alert" class="mt-2 hidden text-right text-sm font-medium text-comb-500"></p>

    <section class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-4" aria-label="Period summary">
        @foreach ($stats as $stat)
            <article data-animate class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-navy-100">
                <h2 class="text-sm font-semibold text-navy-700/70">{{ $stat['label'] }}</h2>
                <p data-stat="{{ $stat['key'] }}" class="mt-2 truncate font-display text-xl font-extrabold {{ $stat['tone'] }}"></p>
                @isset($stat['sub'])
                    <p data-stat="{{ $stat['sub'] }}" class="truncate text-xs font-semibold text-comb-500"></p>
                @endisset
            </article>
        @endforeach
    </section>

    <section data-animate class="mt-6 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-navy-100 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-display text-lg font-bold text-navy-800">Sales, expire payment and payments</h2>
            <ul class="flex flex-wrap items-center gap-4 text-sm text-navy-700" aria-label="Legend">
                <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-navy-500"></span>Sales</li>
                <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-comb-500"></span>Expire payment</li>
                <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-emerald-600"></span>Payments received</li>
            </ul>
        </div>

        <div data-chart class="relative mt-5 transition-opacity duration-150">
            <div data-tooltip role="status" class="pointer-events-none absolute z-10 hidden min-w-52 rounded-2xl bg-navy-900 px-4 py-3 text-sm text-white shadow-xl"></div>
        </div>

        <details class="mt-5 border-t border-navy-100 pt-4">
            <summary class="cursor-pointer text-sm font-semibold text-navy-700 hover:text-ember-600">Show as table</summary>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full whitespace-nowrap text-left text-sm">
                    <thead class="bg-navy-50 text-xs uppercase tracking-wide text-navy-700/70">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Date</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Supply weight</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Supply amount</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Expired</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Expire payment</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Less</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Sales</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Received</th>
                        </tr>
                    </thead>
                    <tbody data-table-body class="divide-y divide-navy-100"></tbody>
                </table>
            </div>
        </details>
    </section>

    <script type="application/json" data-analytics>@json($analytics)</script>
@endsection
