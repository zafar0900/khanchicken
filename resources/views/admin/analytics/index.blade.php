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
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-3xl font-extrabold text-navy-800">Analytics</h1>
                <button type="button" data-open-reset class="inline-flex items-center gap-1.5 rounded-full border border-comb-500/40 px-3.5 py-1.5 text-sm font-semibold text-comb-500 transition-colors hover:bg-comb-500 hover:text-white">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12M9 7V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3"/></svg>
                    Delete all data
                </button>
            </div>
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

    <dialog data-reset-modal aria-labelledby="reset-modal-title"
            class="m-auto w-[calc(100%-2rem)] max-w-md rounded-3xl bg-white p-0 text-navy-800 shadow-2xl backdrop:bg-navy-900/60 backdrop:backdrop-blur-sm">
        <form data-reset-form action="{{ route('admin.data.destroy') }}" class="p-6 text-center sm:p-8" novalidate>
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-comb-500/10 text-comb-500">
                <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
            </span>
            <h2 id="reset-modal-title" class="mt-5 font-display text-2xl font-bold">Delete all data?</h2>
            <p class="mt-2 text-sm text-navy-700/70">
                Every customer, supply and payment will be removed for good. Only the admin account stays. This can't be undone.
            </p>

            <label for="reset-confirm" class="mt-6 block text-left text-sm font-semibold text-navy-800">Type <span class="text-comb-500">DELETE</span> to confirm</label>
            <input id="reset-confirm" name="confirm" type="text" autocomplete="off" spellcheck="false"
                   class="mt-2 w-full rounded-2xl border border-navy-100 px-4 py-3 text-sm outline-none transition focus:border-comb-500 focus:ring-4 focus:ring-comb-500/20">
            <p data-reset-alert role="alert" class="mt-2 hidden text-left text-sm font-medium text-comb-500"></p>

            <div class="mt-8 flex flex-col-reverse gap-3 sm:flex-row sm:justify-center">
                <button type="button" data-close-modal class="btn-ghost justify-center !py-3">Cancel</button>
                <button type="submit" disabled class="inline-flex items-center justify-center gap-2 rounded-full bg-comb-500 px-7 py-3.5 font-semibold text-white transition-colors hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-50">
                    Yes, delete everything
                </button>
            </div>
        </form>
    </dialog>

    <script type="application/json" data-analytics>@json($analytics)</script>
@endsection
