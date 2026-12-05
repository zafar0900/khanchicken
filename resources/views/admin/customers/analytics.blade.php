@extends('layouts.admin')

@section('title', $customer->user->name.' analytics')

@push('scripts')
    @vite('resources/js/admin-customer-analytics.js')
@endpush

@section('content')
    @php
        $stats = [
            ['key' => 'weight', 'label' => 'Supply weight', 'tone' => 'text-navy-800'],
            ['key' => 'supply', 'label' => 'Supply amount', 'tone' => 'text-navy-800'],
            ['key' => 'paid', 'label' => 'Paid', 'tone' => 'text-emerald-600'],
            ['key' => 'remaining', 'label' => 'Current remaining', 'tone' => 'text-comb-500'],
        ];
    @endphp

    <a data-animate href="{{ route('admin.customers.show', $customer) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-navy-700/70 transition-colors hover:text-ember-600">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
        Back to {{ $customer->user->name }}
    </a>

    <div data-animate class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="font-display text-3xl font-extrabold text-navy-800">{{ $customer->user->name }} analytics</h1>
            <p class="mt-1 text-sm text-navy-700/60">Supply and payments for <span data-period class="font-semibold text-navy-800">{{ $analytics['period'] }}</span></p>
        </div>

        <div class="relative w-full sm:w-44">
            <label for="range" class="sr-only">Period</label>
            <select id="range" data-range data-url="{{ route('admin.customers.analytics', $customer) }}"
                    class="w-full cursor-pointer appearance-none rounded-2xl border border-navy-100 bg-white py-3 pl-4 pr-10 text-sm font-semibold text-navy-800 outline-none transition focus:border-ember-500 focus:ring-4 focus:ring-ember-300/40">
                @foreach ($ranges as $value => $label)
                    <option value="{{ $value }}" @selected($analytics['range'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <svg class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-navy-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
        </div>
    </div>

    <section class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4" aria-label="Period summary">
        @foreach ($stats as $stat)
            <article data-animate class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-navy-100">
                <h2 class="text-sm font-semibold text-navy-700/70">{{ $stat['label'] }}</h2>
                <p data-stat="{{ $stat['key'] }}" class="mt-2 truncate font-display text-2xl font-extrabold {{ $stat['tone'] }}"></p>
            </article>
        @endforeach
    </section>

    <section data-animate class="mt-6 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-navy-100 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-display text-lg font-bold text-navy-800">Supply and payments</h2>
            <ul class="flex items-center gap-4 text-sm text-navy-700" aria-label="Legend">
                <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-navy-500"></span>Supply amount</li>
                <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-ember-500"></span>Paid</li>
            </ul>
        </div>

        <div data-chart class="relative mt-5 transition-opacity duration-150">
            <div data-tooltip role="status" class="pointer-events-none absolute z-10 hidden min-w-44 rounded-2xl bg-navy-900 px-4 py-3 text-sm text-white shadow-xl"></div>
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
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Paid</th>
                        </tr>
                    </thead>
                    <tbody data-table-body class="divide-y divide-navy-100"></tbody>
                </table>
            </div>
        </details>
    </section>

    <script type="application/json" data-analytics>@json($analytics)</script>
@endsection
