@extends('layouts.app')

@section('title', 'Our customers | Khan Chicken')
@section('description', 'The shops and families Khan Chicken supplies fresh chicken to.')

@push('scripts')
    @vite('resources/js/customers.js')
@endpush

@section('content')
    @include('frontend.partials.navbar')

    <main class="grain relative overflow-hidden">
        <div class="pointer-events-none absolute -right-40 -top-40 h-[30rem] w-[30rem] rounded-full bg-ember-300/40 blur-3xl"></div>

        <section class="relative mx-auto max-w-7xl px-5 pb-24 pt-32 lg:px-8 lg:pt-40">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-1.5 text-xs font-bold uppercase tracking-[0.2em] text-ember-600 shadow-sm">
                        {{ number_format($totalCustomers) }} {{ Str::plural('customer', $totalCustomers) }}
                    </p>
                    <h1 class="mt-5 font-display text-4xl font-extrabold tracking-tight text-navy-800 sm:text-5xl">Our customers</h1>
                    <p class="mt-3 max-w-xl text-lg text-navy-700/80">The shops and families we supply fresh chicken to every day.</p>
                </div>

                <form data-customer-search action="{{ route('customers') }}" method="GET" role="search" class="relative w-full lg:w-80">
                    <label for="search" class="sr-only">Search customers</label>
                    <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-navy-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>
                    <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Search by name or ID" autocomplete="off"
                           class="w-full rounded-2xl border border-navy-100 bg-white py-3.5 pl-12 pr-4 text-sm text-navy-800 shadow-sm outline-none transition focus:border-ember-500 focus:ring-4 focus:ring-ember-300/40">
                </form>
            </div>

            <div data-results aria-live="polite" class="mt-10">
                @if ($customers->isEmpty())
                    <div class="rounded-3xl bg-white px-6 py-16 text-center shadow-sm ring-1 ring-navy-100">
                        <p class="font-display text-lg font-bold text-navy-800">{{ $search !== '' ? 'No customers match "'.$search.'"' : 'No customers yet' }}</p>
                        <p class="mt-1 text-sm text-navy-700/60">{{ $search !== '' ? 'Try another name or customer ID.' : 'Customers will show here once they join.' }}</p>
                    </div>
                @else
                    <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        @foreach ($customers as $customer)
                            <li class="flex items-center gap-4 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-navy-100">
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-ember-500 font-display text-xl font-bold text-white">
                                    {{ strtoupper(substr($customer->user->name, 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate font-semibold capitalize text-navy-800" title="{{ $customer->user->name }}">{{ $customer->user->name }}</p>
                                    <p class="mt-0.5 text-xs text-navy-700/60">
                                        <span class="font-mono font-semibold text-navy-700">ID {{ $customer->customer_code }}</span>
                                        &middot; Since {{ $customer->created_at->format('M Y') }}
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    @if ($customers->hasPages())
                        <div class="mt-8">
                            {{ $customers->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </section>
    </main>

    @include('frontend.partials.footer')
@endsection
