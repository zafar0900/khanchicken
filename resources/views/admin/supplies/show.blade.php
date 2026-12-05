@extends('layouts.admin')

@section('title', 'Supply from '.$supply->driver_name)

@use('App\Support\Format')

@push('scripts')
    @vite('resources/js/admin-supply-items.js')
@endpush

@section('content')
    @php
        $difference = $supply->supplyAmount() - $supply->farmerAmount();
        $details = [
            ['label' => 'Driver', 'value' => $supply->driver_name],
            ['label' => 'Supply rate', 'value' => 'Rs '.number_format($supply->supply_rate, 2)],
            ['label' => 'Supply amount', 'value' => 'Rs '.number_format($supply->supplyAmount(), 2), 'tone' => 'text-ember-600'],
            ['label' => 'Difference', 'value' => 'Rs '.number_format($difference, 2), 'tone' => $difference < 0 ? 'text-comb-500' : 'text-emerald-600'],
            ['label' => 'Farmer', 'value' => $supply->farmer_name],
            ['label' => 'Farmer rate', 'value' => 'Rs '.number_format($supply->farmer_rate, 2)],
            ['label' => 'Farmer amount', 'value' => 'Rs '.number_format($supply->farmerAmount(), 2)],
            ['label' => 'Last updated', 'value' => $supply->updated_at->diffForHumans()],
        ];
    @endphp

    <a data-animate href="{{ route('admin.supplies.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-navy-700/70 transition-colors hover:text-ember-600">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
        All supplies
    </a>

    <section data-animate class="mt-4 flex flex-col gap-6 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-navy-100 lg:flex-row lg:items-center">
        <div class="flex shrink-0 items-center gap-4 lg:border-r lg:border-navy-100 lg:pr-8">
            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-ember-500 text-white">
                <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h11v9H3zM14 10h4l3 3v3h-7M7.5 19a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Zm10 0a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z"/></svg>
            </span>
            <div>
                <h1 class="font-display text-2xl font-extrabold text-navy-800">{{ $supply->supply_date->format('j M Y') }}</h1>
                <p class="mt-0.5 text-sm text-navy-700/70">{{ $supply->supply_date->format('l') }} &middot; {{ number_format($supply->supply_weight, 2) }} kg</p>
            </div>
        </div>

        <dl class="grid flex-1 grid-cols-2 gap-x-6 gap-y-3 text-sm sm:grid-cols-4">
            @foreach ($details as $detail)
                <div class="min-w-0">
                    <dt class="text-xs text-navy-700/60">{{ $detail['label'] }}</dt>
                    <dd class="truncate font-semibold {{ $detail['tone'] ?? 'text-navy-800' }}" title="{{ $detail['value'] }}">{{ $detail['value'] }}</dd>
                </div>
            @endforeach
        </dl>

        <div data-expired-box class="contents">
            @include('admin.supplies.partials.expired')
        </div>
    </section>

    @php
        $inputClass = 'mt-1.5 w-full rounded-2xl border border-navy-100 px-4 py-2.5 text-sm text-navy-800 outline-none transition focus:border-ember-500 focus:ring-4 focus:ring-ember-300/40';
        $unitClass = 'pointer-events-none absolute bottom-0 top-1.5 flex items-center text-sm font-semibold text-navy-700/60';
    @endphp

    <div class="mt-6 grid items-start gap-6 lg:grid-cols-4">
        <section data-animate class="overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-navy-100 lg:col-span-3">
            <div class="flex items-center justify-between gap-4 border-b border-navy-100 px-5 py-4">
                <h2 class="font-display text-lg font-bold text-navy-800">Customers in this supply</h2>
                <span class="rounded-full bg-navy-50 px-3 py-1 text-xs font-semibold text-navy-700">Rate Rs {{ number_format($supply->supply_rate, 2) }} / kg</span>
            </div>

            <div data-items aria-live="polite" class="transition-opacity duration-150">
                @include('admin.supplies.partials.items')
            </div>
        </section>

        <aside data-animate data-item-panel
               data-search-url="{{ route('admin.supplies.customers', $supply) }}"
               data-store-url="{{ route('admin.supplies.items.store', $supply) }}"
               data-supply-rate="{{ $supply->supply_rate }}"
               class="order-first rounded-3xl bg-white p-5 shadow-sm ring-1 ring-navy-100 lg:sticky lg:top-24 lg:order-none">
            <div class="flex items-start justify-between gap-3">
                <h2 data-panel-title class="font-display text-lg font-bold text-navy-800">Add customer</h2>
                <button type="button" data-cancel-edit class="hidden text-sm font-semibold text-navy-700/60 hover:text-navy-800">Cancel</button>
            </div>
            <p class="mt-1 text-sm text-navy-700/60">
                Left to give out <span data-remaining class="font-semibold text-navy-800">{{ number_format($remainingWeight, 2) }}</span> kg
            </p>

            <div data-panel-alert class="mt-4 hidden rounded-2xl px-4 py-3 text-sm font-medium"></div>

            <form data-item-form novalidate class="mt-4 space-y-4">
                <input type="hidden" name="customer_id">

                <div data-search-box class="relative">
                    <label for="customer-search" class="text-sm font-semibold text-navy-800">Customer</label>
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3.5 top-[calc(50%+3px)] h-4 w-4 -translate-y-1/2 text-navy-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>
                        <input id="customer-search" type="search" data-customer-search autocomplete="off" maxlength="100" role="combobox" aria-expanded="false" aria-controls="customer-results"
                               class="{{ $inputClass }} pl-10 placeholder:text-navy-300" placeholder="Name, phone or ID">
                    </div>
                    <ul id="customer-results" data-search-results role="listbox"
                        class="absolute inset-x-0 z-20 mt-1.5 hidden max-h-72 overflow-y-auto rounded-2xl bg-white py-1.5 shadow-xl ring-1 ring-navy-100"></ul>
                </div>

                <div data-selected class="hidden items-center justify-between gap-3 rounded-2xl bg-cream px-4 py-3 ring-1 ring-ember-300/60">
                    <div class="min-w-0">
                        <p data-selected-name class="truncate font-semibold text-navy-800"></p>
                        <p data-selected-meta class="truncate font-mono text-xs text-navy-700/60"></p>
                    </div>
                    <button type="button" data-change-customer class="shrink-0 text-sm font-semibold text-ember-600 hover:text-ember-500">Change</button>
                </div>
                <p data-error="customer_id" class="hidden text-sm text-comb-500"></p>

                <div data-amounts class="hidden space-y-4">
                    <div>
                        <label for="item-weight" class="text-sm font-semibold text-navy-800">Weight</label>
                        <div class="relative">
                            <input id="item-weight" name="weight" type="number" inputmode="decimal" min="0" step="0.01" class="{{ $inputClass }} pr-11" placeholder="0.00">
                            <span class="{{ $unitClass }} right-4">kg</span>
                        </div>
                        <p data-error="weight" class="mt-1.5 hidden text-sm text-comb-500"></p>
                    </div>

                    <div>
                        <label for="item-less" class="text-sm font-semibold text-navy-800">Less <span class="font-normal text-navy-700/50">per kg</span></label>
                        <div class="relative">
                            <span class="{{ $unitClass }} left-4">Rs</span>
                            <input id="item-less" name="less_amount" type="number" inputmode="decimal" min="0" step="0.01" class="{{ $inputClass }} pl-11" placeholder="0.00">
                        </div>
                        <p data-error="less_amount" class="mt-1.5 hidden text-sm text-comb-500"></p>
                    </div>

                    <dl class="space-y-1.5 rounded-2xl bg-navy-50 px-4 py-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-navy-700/70">Rate</dt>
                            <dd class="font-semibold text-navy-800">Rs <span data-preview-rate>0.00</span> / kg</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-navy-700/70">Payment</dt>
                            <dd class="font-semibold text-ember-600">Rs <span data-preview-payment>0.00</span></dd>
                        </div>
                    </dl>

                    <button type="submit" data-item-submit class="btn-primary w-full justify-center !py-3 text-sm disabled:cursor-wait disabled:opacity-70">Save</button>
                    <button type="button" data-remove-item class="hidden w-full rounded-full py-2 text-sm font-semibold text-comb-500 transition-colors hover:bg-comb-500/5">Remove from this supply</button>
                </div>
            </form>

            <div class="mt-5 border-t border-navy-100 pt-5">
                <button type="button" data-open-expire
                        class="inline-flex w-full items-center justify-center gap-2 rounded-full border-2 border-comb-500/30 py-2.5 text-sm font-semibold text-comb-500 transition-colors hover:border-comb-500 hover:bg-comb-500/5">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9 2.4 17.5A2 2 0 0 0 4.1 20.5h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                    Expire
                </button>
            </div>
        </aside>
    </div>

    <dialog data-expire-modal aria-labelledby="expire-modal-title"
            class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-3xl bg-white p-0 text-navy-800 shadow-2xl backdrop:bg-navy-900/60 backdrop:backdrop-blur-sm">
        <form data-expire-form action="{{ route('admin.supplies.expire', $supply) }}" method="POST" novalidate class="p-6 sm:p-8">
            @csrf
            @method('PUT')

            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 id="expire-modal-title" class="font-display text-2xl font-bold">Expire supply</h2>
                    <p class="mt-1 text-sm text-navy-700/60">Weight that went bad and can't be given to customers.</p>
                </div>
                <button type="button" data-close-expire aria-label="Close" class="rounded-full p-1.5 text-navy-300 hover:bg-navy-50 hover:text-navy-800">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>

            <div data-expire-alert role="alert" class="mt-5 hidden rounded-2xl border border-comb-500/30 bg-comb-500/10 px-4 py-3 text-sm font-medium text-comb-500"></div>

            <div class="mt-6">
                <label for="expired_weight" class="text-sm font-semibold">Expire weight</label>
                <div class="relative">
                    <input id="expired_weight" name="expired_weight" type="number" inputmode="decimal" min="0" step="0.01"
                           value="{{ $supply->expired_weight > 0 ? $supply->expired_weight : '' }}"
                           class="{{ $inputClass }} !py-3 pr-11" placeholder="0.00">
                    <span class="{{ $unitClass }} right-4">kg</span>
                </div>
                <p data-error="expired_weight" class="mt-1.5 hidden text-sm text-comb-500"></p>
                <p class="mt-1.5 text-xs text-navy-700/50">Save 0 to clear it.</p>
            </div>

            <div class="mt-8 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button type="button" data-close-expire class="btn-ghost justify-center !py-3">Cancel</button>
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-comb-500 px-7 py-3 font-semibold text-white transition-colors hover:bg-red-700 disabled:cursor-wait disabled:opacity-70">
                    <span data-expire-label>Save</span>
                </button>
            </div>
        </form>
    </dialog>
@endsection
