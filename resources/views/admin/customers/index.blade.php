@extends('layouts.admin')

@section('title', 'Customers')

@push('scripts')
    @vite('resources/js/admin-customers.js')
@endpush

@section('content')
    @php
        $stats = [
            ['label' => 'Total customers', 'value' => number_format($totalCustomers), 'tone' => 'bg-ember-500', 'icon' => 'M17 20v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1m18 0v-1a4 4 0 0 0-3-3.87M14 4.13a4 4 0 0 1 0 7.75M14 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z'],
            ['label' => 'Total remaining', 'value' => 'Rs '.number_format($totalRemaining, 2), 'tone' => 'bg-navy-700', 'icon' => 'M12 3v18m4-14H10a3 3 0 0 0 0 6h4a3 3 0 0 1 0 6H7'],
            ['label' => 'Total current remaining', 'value' => 'Rs '.number_format($totalCurrentRemaining, 2), 'tone' => 'bg-comb-500', 'icon' => 'M3 7h11v9H3zM14 10h4l3 3v3h-7M7.5 19a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Zm10 0a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z'],
        ];
    @endphp

    <div data-animate class="flex items-center justify-between gap-4">
        <h1 class="font-display text-3xl font-extrabold text-navy-800 sm:text-4xl">Customers</h1>

        <button type="button" data-open-record-modal class="btn-primary shrink-0 !px-5 !py-3 text-sm">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14m7-7H5"/></svg>
            Add customer
        </button>
    </div>

    <section class="mt-6 grid gap-5 sm:grid-cols-3" aria-label="Customer summary">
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
        @php
            $selectClass = 'w-full cursor-pointer appearance-none rounded-2xl border border-navy-100 bg-white py-3 pl-4 pr-10 text-sm font-medium text-navy-800 outline-none transition focus:border-ember-500 focus:ring-4 focus:ring-ember-300/40';
            $chevron = '<svg class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-navy-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>';
        @endphp

        <form data-filter-form method="GET" action="{{ route('admin.customers.index') }}" role="search"
              class="flex flex-col gap-3 border-b border-navy-100 p-4 sm:p-5 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-navy-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>
                <label for="search" class="sr-only">Search customers</label>
                <input id="search" name="search" type="search" value="{{ $filters['search'] }}" autocomplete="off" maxlength="100"
                       class="w-full rounded-2xl border border-navy-100 py-3 pl-12 pr-4 text-sm text-navy-800 outline-none transition placeholder:text-navy-300 focus:border-ember-500 focus:ring-4 focus:ring-ember-300/40"
                       placeholder="Search by name, phone, customer ID or email">
            </div>

            <div class="flex gap-3">
                <div class="relative flex-1 sm:w-52 sm:flex-none">
                    <label for="sort" class="sr-only">Sort by</label>
                    <select id="sort" name="sort" data-default="newest" class="{{ $selectClass }}">
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    {!! $chevron !!}
                </div>

                <a href="{{ route('admin.customers.index') }}" data-clear-filters @class(['btn-ghost justify-center !px-5 !py-2.5 text-sm', 'hidden' => ! $filtering])>Clear</a>
            </div>
        </form>

        {{-- Everything below is swapped in place while the admin types --}}
        <div data-results aria-live="polite" class="transition-opacity duration-150">
        @if ($filtering)
            <p class="border-b border-navy-100 bg-cream/60 px-5 py-3 text-sm text-navy-700/70">
                Found <span class="font-semibold text-navy-800">{{ number_format($customers->total()) }}</span>
                {{ Str::plural('customer', $customers->total()) }}
                @if ($filters['search'] !== '')
                    for "<span class="font-semibold text-navy-800">{{ $filters['search'] }}</span>"
                @endif
            </p>
        @endif

        @if ($customers->isEmpty() && $filtering)
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-navy-50 text-navy-500">
                    <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>
                </span>
                <h2 class="mt-5 font-display text-xl font-bold text-navy-800">No customers match</h2>
                <p class="mt-1 text-navy-700/60">Try a different name, phone, customer ID or email.</p>
                <a href="{{ route('admin.customers.index') }}" class="btn-ghost mt-6 !py-2.5 text-sm">Clear search</a>
            </div>
        @elseif ($customers->isEmpty())
            <div class="px-6 py-20 text-center">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-ember-300/30 text-ember-600">
                    <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1m11-12a4 4 0 1 1-8 0 4 4 0 0 1 8 0Zm5 0v6m3-3h-6"/></svg>
                </span>
                <h2 class="mt-5 font-display text-xl font-bold text-navy-800">No customers yet</h2>
                <p class="mt-1 text-navy-700/60">Click "Add customer" to save your first one.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-left text-sm">
                    <thead class="bg-navy-50 text-xs uppercase tracking-wide text-navy-700/70">
                        <tr>
                            <th scope="col" class="px-3.5 py-3.5 font-semibold">ID</th>
                            <th scope="col" class="px-3.5 py-3.5 font-semibold">Name</th>
                            <th scope="col" class="px-3.5 py-3.5 font-semibold">Phone</th>
                            <th scope="col" class="px-3.5 py-3.5 font-semibold">Email</th>
                            <th scope="col" class="px-3.5 py-3.5 font-semibold">Password</th>
                            <th scope="col" class="px-3.5 py-3.5 text-right font-semibold">Total remaining</th>
                            <th scope="col" class="px-3.5 py-3.5 text-right font-semibold">Current remaining</th>
                            <th scope="col" class="px-3.5 py-3.5 text-right font-semibold">Less</th>
                            <th scope="col" class="px-3.5 py-3.5 text-center font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-navy-100">
                        @foreach ($customers as $customer)
                            <tr class="transition-colors hover:bg-cream"
                                data-record="{{ json_encode($customer->actionData()) }}">
                                <td class="px-3.5 py-3.5 font-mono font-semibold text-navy-800">{{ $customer->customer_code }}</td>
                                <td class="px-3.5 py-3.5 font-semibold text-navy-800">{{ $customer->user->name }}</td>
                                <td class="px-3.5 py-3.5 text-navy-700">{{ $customer->phone }}</td>
                                <td class="px-3.5 py-3.5 text-navy-700">{{ $customer->user->email }}</td>
                                <td class="px-3.5 py-3.5 font-mono text-navy-800">{{ $customer->login_password }}</td>
                                <td @class(['px-3.5 py-3.5 text-right font-semibold', 'text-navy-800' => $customer->total_remaining > 0, 'text-emerald-600' => $customer->total_remaining == 0])>Rs {{ number_format($customer->total_remaining, 2) }}</td>
                                <td @class([
                                    'px-3.5 py-3.5 text-right font-semibold',
                                    'text-comb-500' => $customer->supply_remaining > 0,
                                    'text-emerald-600' => $customer->supply_remaining == 0,
                                ])>Rs {{ number_format($customer->supply_remaining, 2) }}</td>
                                <td class="px-3.5 py-3.5 text-right font-semibold text-navy-700">Rs {{ number_format($customer->less_amount, 2) }}</td>
                                <td class="px-3.5 py-3.5">
                                    <div class="flex items-center justify-center gap-0.5">
                                        <a href="{{ route('admin.customers.show', $customer) }}" data-action="view" title="View" aria-label="View {{ $customer->user->name }}"
                                           class="rounded-xl p-1.5 text-navy-500 transition-colors hover:bg-navy-50 hover:text-navy-800">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </a>
                                        <button type="button" data-action="edit" title="Edit" aria-label="Edit {{ $customer->user->name }}"
                                                class="rounded-xl p-1.5 text-ember-600 transition-colors hover:bg-ember-300/20">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.9 3.6a2.1 2.1 0 0 1 3 3L8 18.5 4 20l1.5-4L16.9 3.6Z"/></svg>
                                        </button>
                                        <button type="button" data-action="delete" title="Delete" aria-label="Delete {{ $customer->user->name }}"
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

            @if ($customers->hasPages())
                <div class="border-t border-navy-100 px-5 py-4">
                    {{ $customers->links() }}
                </div>
            @endif
        @endif
        </div>
    </section>

    @include('admin.customers.partials.form-modal')
    @include('admin.customers.partials.delete-modal')
@endsection
