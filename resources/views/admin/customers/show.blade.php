@extends('layouts.admin')

@section('title', $customer->user->name)

@push('scripts')
    @vite('resources/js/admin-customers.js')
@endpush

@section('content')
    @php
        $paid = $customer->remaining_payment == 0;
    @endphp

    <a data-animate href="{{ route('admin.customers.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-navy-700/70 transition-colors hover:text-ember-600">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
        All customers
    </a>

    <section data-animate data-customer="{{ json_encode($customer->actionData()) }}"
             class="mt-4 flex flex-col gap-6 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-navy-100 sm:flex-row sm:items-center sm:justify-between sm:p-8">
        <div class="flex items-center gap-5">
            <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-ember-500 font-display text-3xl font-bold text-white">
                {{ strtoupper(substr($customer->user->name, 0, 1)) }}
            </span>
            <div class="min-w-0">
                <h1 class="truncate font-display text-3xl font-extrabold text-navy-800">{{ $customer->user->name }}</h1>
                <div class="mt-1.5 flex flex-wrap items-center gap-2 text-sm">
                    <span class="rounded-full bg-navy-50 px-3 py-0.5 font-mono font-semibold text-navy-700">ID {{ $customer->customer_code }}</span>
                    <span @class([
                        'rounded-full px-3 py-0.5 font-semibold',
                        'bg-emerald-50 text-emerald-700' => $paid,
                        'bg-comb-500/10 text-comb-500' => ! $paid,
                    ])>{{ $paid ? 'Fully paid' : 'Payment pending' }}</span>
                </div>
            </div>
        </div>

        <div class="flex gap-3">
            <button type="button" data-action="edit" class="btn-ghost flex-1 justify-center !px-5 !py-2.5 text-sm sm:flex-none">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.9 3.6a2.1 2.1 0 0 1 3 3L8 18.5 4 20l1.5-4L16.9 3.6Z"/></svg>
                Edit
            </button>
            <button type="button" data-action="delete" class="inline-flex flex-1 items-center justify-center gap-2 rounded-full border-2 border-comb-500/30 px-5 py-2.5 text-sm font-semibold text-comb-500 transition-colors hover:border-comb-500 hover:bg-comb-500/5 sm:flex-none">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12M9 7V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3"/></svg>
                Delete
            </button>
        </div>
    </section>

    <div class="mt-6 grid gap-5 lg:grid-cols-3">
        <section data-animate class="rounded-3xl bg-navy-800 p-6 text-white shadow-sm sm:p-8">
            <h2 class="text-sm font-semibold text-navy-100/70">Remaining payment</h2>
            <p @class(['mt-3 font-display text-4xl font-extrabold', 'text-emerald-400' => $paid, 'text-ember-400' => ! $paid])>
                Rs {{ number_format($customer->remaining_payment, 2) }}
            </p>
            <p class="mt-2 text-sm text-navy-100/70">
                {{ $paid ? 'Nothing left to collect from this customer.' : 'Still to be collected from this customer.' }}
            </p>
            <div class="mt-5 flex items-center justify-between border-t border-white/10 pt-4 text-sm">
                <span class="text-navy-100/70">Less</span>
                <span class="font-semibold">Rs {{ number_format($customer->less_amount, 2) }}</span>
            </div>
        </section>

        <section data-animate class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-navy-100 sm:p-8">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-ember-500 text-white">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="7" y="2" width="10" height="20" rx="2"/><path stroke-linecap="round" d="M11 18h2"/></svg>
                </span>
                <h2 class="font-display text-lg font-bold text-navy-800">Mobile app login</h2>
            </div>

            <dl class="mt-5 space-y-4 text-sm">
                <div>
                    <dt class="text-navy-700/60">Email</dt>
                    <dd class="mt-0.5 break-all font-semibold text-navy-800">{{ $customer->user->email }}</dd>
                </div>
                <div>
                    <dt class="text-navy-700/60">Password</dt>
                    <dd class="mt-0.5 font-mono text-lg font-semibold tracking-wider text-navy-800">{{ $customer->login_password }}</dd>
                </div>
            </dl>
        </section>

        <section data-animate class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-navy-100 sm:p-8">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-navy-700 text-white">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/></svg>
                </span>
                <h2 class="font-display text-lg font-bold text-navy-800">Contact</h2>
            </div>

            <dl class="mt-5 space-y-4 text-sm">
                <div>
                    <dt class="text-navy-700/60">Phone</dt>
                    <dd class="mt-0.5">
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $customer->phone) }}" class="font-semibold text-navy-800 underline-offset-4 hover:text-ember-600 hover:underline">{{ $customer->phone }}</a>
                    </dd>
                </div>
                <div>
                    <dt class="text-navy-700/60">Customer since</dt>
                    <dd class="mt-0.5 font-semibold text-navy-800">{{ $customer->created_at->format('j M Y, g:i A') }}</dd>
                </div>
                <div>
                    <dt class="text-navy-700/60">Last updated</dt>
                    <dd class="mt-0.5 font-semibold text-navy-800">{{ $customer->updated_at->diffForHumans() }}</dd>
                </div>
            </dl>
        </section>
    </div>

    @include('admin.customers.partials.form-modal')
    @include('admin.customers.partials.delete-modal')
@endsection
