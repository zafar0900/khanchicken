@extends('layouts.admin')

@section('title', 'Supply')

@push('scripts')
    @vite('resources/js/admin-supplies.js')
@endpush

@section('content')
    @php
        $stats = [
            ['label' => 'Total supplies', 'value' => number_format($totalSupplies), 'tone' => 'bg-ember-500', 'icon' => 'M3 7h11v9H3zM14 10h4l3 3v3h-7M7.5 19a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Zm10 0a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z'],
            ['label' => 'Total weight', 'value' => number_format($totalWeight, 2).' kg', 'tone' => 'bg-navy-700', 'icon' => 'M6 8h12l2 12H4L6 8Zm3 0a3 3 0 1 1 6 0'],
            ['label' => 'Total supply amount', 'value' => 'Rs '.number_format($totalAmount, 2), 'tone' => 'bg-comb-500', 'icon' => 'M12 3v18m4-14H10a3 3 0 0 0 0 6h4a3 3 0 0 1 0 6H7'],
        ];
        $fieldClass = 'rounded-2xl border border-navy-100 py-3 text-sm text-navy-800 outline-none transition focus:border-ember-500 focus:ring-4 focus:ring-ember-300/40';
    @endphp

    <div data-animate class="flex items-center justify-between gap-4">
        <h1 class="font-display text-3xl font-extrabold text-navy-800 sm:text-4xl">Supply</h1>

        <button type="button" data-open-record-modal class="btn-primary shrink-0 !px-5 !py-3 text-sm">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14m7-7H5"/></svg>
            Add new supply
        </button>
    </div>

    <section class="mt-6 grid gap-5 sm:grid-cols-3" aria-label="Supply summary">
        @foreach ($stats as $stat)
            <article data-animate class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-navy-100">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-navy-700/70">{{ $stat['label'] }}</h2>
                    <span class="flex h-10 w-10 items-center justify-center rounded-2xl {{ $stat['tone'] }} text-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $stat['icon'] }}"/></svg>
                    </span>
                </div>
                <p class="mt-4 truncate font-display text-3xl font-extrabold text-navy-800" title="{{ $stat['value'] }}">{{ $stat['value'] }}</p>
            </article>
        @endforeach
    </section>

    <section data-animate class="mt-6 overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-navy-100">
        <form data-filter-form method="GET" action="{{ route('admin.supplies.index') }}" role="search"
              class="flex flex-col gap-3 border-b border-navy-100 p-4 sm:p-5 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-navy-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>
                <label for="search" class="sr-only">Search supplies</label>
                <input id="search" name="search" type="search" value="{{ $filters['search'] }}" autocomplete="off" maxlength="100"
                       class="{{ $fieldClass }} w-full pl-12 pr-4 placeholder:text-navy-300"
                       placeholder="Search by driver or farmer name">
            </div>

            <div class="flex flex-col gap-3 sm:flex-row">
                <div class="flex gap-3">
                    <label class="relative flex-1">
                        <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-xs font-semibold uppercase text-navy-700/60">From</span>
                        <input name="from" type="date" value="{{ $filters['from'] }}" aria-label="From date" class="{{ $fieldClass }} w-full cursor-pointer pl-14 pr-3">
                    </label>
                    <label class="relative flex-1">
                        <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-xs font-semibold uppercase text-navy-700/60">To</span>
                        <input name="to" type="date" value="{{ $filters['to'] }}" aria-label="To date" class="{{ $fieldClass }} w-full cursor-pointer pl-10 pr-3">
                    </label>
                </div>

                <a href="{{ route('admin.supplies.index') }}" data-clear-filters @class(['btn-ghost justify-center !px-5 !py-2.5 text-sm', 'hidden' => ! $filtering])>Clear</a>
            </div>
        </form>

        {{-- Everything below is swapped in place while the admin filters --}}
        <div data-results aria-live="polite" class="transition-opacity duration-150">
        @if ($filtering)
            <p class="border-b border-navy-100 bg-cream/60 px-5 py-3 text-sm text-navy-700/70">
                Found <span class="font-semibold text-navy-800">{{ number_format($supplies->total()) }}</span>
                {{ Str::plural('supply', $supplies->total()) }}
                @if ($filters['search'] !== '')
                    for "<span class="font-semibold text-navy-800">{{ $filters['search'] }}</span>"
                @endif
                @if ($filters['from'] !== '' && $filters['to'] !== '')
                    from {{ \Carbon\Carbon::parse($filters['from'])->format('j M Y') }} to {{ \Carbon\Carbon::parse($filters['to'])->format('j M Y') }}
                @elseif ($filters['from'] !== '')
                    from {{ \Carbon\Carbon::parse($filters['from'])->format('j M Y') }} onwards
                @elseif ($filters['to'] !== '')
                    up to {{ \Carbon\Carbon::parse($filters['to'])->format('j M Y') }}
                @endif
            </p>
        @endif

        @if ($supplies->isEmpty() && $filtering)
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-navy-50 text-navy-500">
                    <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>
                </span>
                <h2 class="mt-5 font-display text-xl font-bold text-navy-800">No supplies match</h2>
                <p class="mt-1 text-navy-700/60">Try a different name or date range.</p>
                <a href="{{ route('admin.supplies.index') }}" class="btn-ghost mt-6 !py-2.5 text-sm">Clear filters</a>
            </div>
        @elseif ($supplies->isEmpty())
            <div class="px-6 py-20 text-center">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-ember-300/30 text-ember-600">
                    <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h11v9H3zM14 10h4l3 3v3h-7M7.5 19a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Zm10 0a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z"/></svg>
                </span>
                <h2 class="mt-5 font-display text-xl font-bold text-navy-800">No supplies yet</h2>
                <p class="mt-1 text-navy-700/60">Click "Add new supply" to save the first one.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-left text-sm">
                    <thead class="bg-navy-50 text-xs uppercase tracking-wide text-navy-700/70">
                        <tr>
                            <th scope="col" class="px-3.5 py-3.5 font-semibold">Date</th>
                            <th scope="col" class="px-3.5 py-3.5 font-semibold">Driver</th>
                            <th scope="col" class="px-3.5 py-3.5 text-right font-semibold">Weight</th>
                            <th scope="col" class="px-3.5 py-3.5 text-right font-semibold">Supply rate</th>
                            <th scope="col" class="px-3.5 py-3.5 font-semibold">Farmer</th>
                            <th scope="col" class="px-3.5 py-3.5 text-right font-semibold">Farmer rate</th>
                            <th scope="col" class="px-3.5 py-3.5 text-center font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-navy-100">
                        @foreach ($supplies as $supply)
                            <tr class="transition-colors hover:bg-cream" data-record="{{ json_encode($supply->actionData()) }}">
                                <td class="px-3.5 py-3.5 font-semibold text-navy-800">{{ $supply->supply_date->format('j M Y') }}</td>
                                <td class="px-3.5 py-3.5 text-navy-800">{{ $supply->driver_name }}</td>
                                <td class="px-3.5 py-3.5 text-right font-semibold text-navy-800">{{ number_format($supply->supply_weight, 2) }} kg</td>
                                <td class="px-3.5 py-3.5 text-right text-navy-700">Rs {{ number_format($supply->supply_rate, 2) }}</td>
                                <td class="px-3.5 py-3.5 text-navy-800">{{ $supply->farmer_name }}</td>
                                <td class="px-3.5 py-3.5 text-right text-navy-700">Rs {{ number_format($supply->farmer_rate, 2) }}</td>
                                <td class="px-3.5 py-3.5">
                                    <div class="flex items-center justify-center gap-0.5">
                                        @if ($supply->isComplete())
                                            <span title="All weight given out or expired" aria-label="Complete" class="p-1.5 text-emerald-600">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 2.5l2.4 1.8 3-.1.9 2.9 2.4 1.8-1 2.8 1 2.8-2.4 1.8-.9 2.9-3-.1L12 21.5l-2.4-1.8-3 .1-.9-2.9-2.4-1.8 1-2.8-1-2.8 2.4-1.8.9-2.9 3 .1L12 2.5Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m8.5 12 2.4 2.4 4.6-4.8"/></svg>
                                            </span>
                                        @else
                                            <span class="invisible p-1.5" aria-hidden="true"><span class="block h-5 w-5"></span></span>
                                        @endif
                                        <a href="{{ route('admin.supplies.show', $supply) }}" title="View" aria-label="View supply from {{ $supply->driver_name }}"
                                           class="rounded-xl p-1.5 text-navy-500 transition-colors hover:bg-navy-50 hover:text-navy-800">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </a>
                                        <button type="button" data-action="edit" title="Edit" aria-label="Edit supply from {{ $supply->driver_name }}"
                                                class="rounded-xl p-1.5 text-ember-600 transition-colors hover:bg-ember-300/20">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.9 3.6a2.1 2.1 0 0 1 3 3L8 18.5 4 20l1.5-4L16.9 3.6Z"/></svg>
                                        </button>
                                        <button type="button" data-action="delete" title="Delete" aria-label="Delete supply from {{ $supply->driver_name }}"
                                                class="rounded-xl p-1.5 text-comb-500 transition-colors hover:bg-comb-500/10">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12M9 7V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($supplies->hasPages())
                <div class="border-t border-navy-100 px-5 py-4">
                    {{ $supplies->links() }}
                </div>
            @endif
        @endif
        </div>
    </section>

    @include('admin.supplies.partials.form-modal')
    @include('admin.supplies.partials.delete-modal')
@endsection
