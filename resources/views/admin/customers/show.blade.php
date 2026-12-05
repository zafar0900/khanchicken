@extends('layouts.admin')

@section('title', $customer->user->name)

@push('scripts')
    @vite('resources/js/admin-customer-payments.js')
@endpush

@section('content')
    @php
        $paid = $totals['total_remaining'] == 0;
        $details = [
            ['label' => 'Total supply', 'value' => number_format($totals['weight'], 2).' kg'],
            ['label' => 'Total payment', 'value' => 'Rs '.number_format($totals['payment'], 2)],
            ['label' => 'Current remaining', 'value' => 'Rs '.number_format($totals['remaining'], 2), 'tone' => $totals['remaining'] > 0 ? 'text-comb-500' : 'text-emerald-600'],
            ['label' => 'Total remaining', 'value' => 'Rs '.number_format($totals['total_remaining'], 2), 'tone' => $totals['total_remaining'] > 0 ? 'text-comb-500' : 'text-emerald-600'],
            ['label' => 'Total paid', 'value' => 'Rs '.number_format($totals['paid'], 2), 'tone' => 'text-emerald-600'],
            ['label' => 'Total less', 'value' => 'Rs '.number_format($totals['less'], 2)],
            ['label' => 'Phone', 'value' => $customer->phone, 'href' => 'tel:'.preg_replace('/[^0-9+]/', '', $customer->phone)],
            ['label' => 'Login email', 'value' => $customer->user->email, 'wide' => true],
            ['label' => 'Password', 'value' => $customer->login_password, 'mono' => true],
        ];
        $statusStyles = [
            \App\Models\SupplyItem::STATUS_PAID => ['Paid', 'bg-emerald-50 text-emerald-700'],
            \App\Models\SupplyItem::STATUS_PENDING => ['Pending', 'bg-ember-300/30 text-ember-600'],
            \App\Models\SupplyItem::STATUS_UNPAID => ['Unpaid', 'bg-comb-500/10 text-comb-500'],
        ];
    @endphp

    <a data-animate href="{{ route('admin.customers.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-navy-700/70 transition-colors hover:text-ember-600">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
        All customers
    </a>

    <section data-animate
             class="mt-4 flex flex-col gap-6 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-navy-100 lg:flex-row lg:items-center">
        <div class="flex min-w-0 shrink-0 items-center gap-4 lg:max-w-64 lg:border-r lg:border-navy-100 lg:pr-8">
            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-ember-500 font-display text-2xl font-bold text-white">
                {{ strtoupper(substr($customer->user->name, 0, 1)) }}
            </span>
            <div class="min-w-0">
                <h1 class="truncate font-display text-2xl font-extrabold text-navy-800" title="{{ $customer->user->name }}">{{ $customer->user->name }}</h1>
                <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs">
                    <span class="rounded-full bg-navy-50 px-2.5 py-0.5 font-mono font-semibold text-navy-700">ID {{ $customer->customer_code }}</span>
                    <span @class([
                        'rounded-full px-2.5 py-0.5 font-semibold',
                        'bg-emerald-50 text-emerald-700' => $paid,
                        'bg-comb-500/10 text-comb-500' => ! $paid,
                    ])>{{ $paid ? 'Fully paid' : 'Payment pending' }}</span>
                </div>
            </div>
        </div>

        <dl class="grid min-w-0 flex-1 grid-cols-2 gap-x-5 gap-y-3 text-sm sm:grid-cols-4 lg:grid-cols-5">
            @foreach ($details as $detail)
                <div @class(['min-w-0', 'col-span-2' => $detail['wide'] ?? false])>
                    <dt class="text-xs text-navy-700/60">{{ $detail['label'] }}</dt>
                    <dd @class([
                        'truncate font-semibold',
                        $detail['tone'] ?? 'text-navy-800',
                        'font-mono tracking-wider' => $detail['mono'] ?? false,
                    ]) title="{{ $detail['value'] }}">
                        @isset($detail['href'])
                            <a href="{{ $detail['href'] }}" class="underline-offset-4 hover:text-ember-600 hover:underline">{{ $detail['value'] }}</a>
                        @else
                            {{ $detail['value'] }}
                        @endisset
                    </dd>
                </div>
            @endforeach
        </dl>

        <div class="flex shrink-0 gap-2 lg:w-36 lg:flex-col">
            <button type="button" data-open-add-payment data-current="{{ $totals['remaining'] }}" data-total="{{ $totals['total_remaining'] }}" aria-label="Add payment for {{ $customer->user->name }}"
                    class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-3 py-2 text-sm font-semibold text-white shadow-lg shadow-emerald-600/20 transition-colors hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-navy-100 disabled:text-navy-700/50 disabled:shadow-none"
                    @disabled($totals['total_remaining'] == 0)>
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path stroke-linecap="round" d="M6 9.5v5m12-5v5"/></svg>
                Add payment
            </button>
            <a href="{{ route('admin.customers.analytics', $customer) }}"
               class="flex flex-1 items-center justify-center gap-2 rounded-xl border border-navy-100 px-3 py-2 text-sm font-semibold text-navy-700 transition-colors hover:border-navy-700 hover:text-navy-800">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 20V10m6 10V4m6 16v-7m4 7H2"/></svg>
                Analytics
            </a>
        </div>
    </section>

    <section data-animate class="mt-6 overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-navy-100">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-navy-100 px-5 py-3">
            <nav class="flex gap-1 rounded-2xl bg-navy-50 p-1" aria-label="Customer records">
                @foreach ($tabs as $key => $label)
                    @php
                        $count = $key === 'supplies' ? $items->total() : $payments->total();
                    @endphp
                    <a href="{{ route('admin.customers.show', [$customer, 'tab' => $key]) }}" @if ($tab === $key) aria-current="page" @endif
                       @class([
                           'flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition-colors',
                           'bg-white text-navy-800 shadow-sm' => $tab === $key,
                           'text-navy-700/70 hover:text-navy-800' => $tab !== $key,
                       ])>
                        {{ $label }}
                        <span @class([
                            'rounded-full px-2 py-0.5 text-xs',
                            'bg-ember-500 text-white' => $tab === $key,
                            'bg-navy-100 text-navy-700' => $tab !== $key,
                        ])>{{ number_format($count) }}</span>
                    </a>
                @endforeach
            </nav>
            @if ($tab === 'payments')
                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Rs {{ number_format($otherPaid, 2) }} received</span>
            @endif
        </div>

        @if ($tab === 'supplies' && $items->isEmpty())
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-ember-300/30 text-ember-600">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h11v9H3zM14 10h4l3 3v3h-7M7.5 19a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Zm10 0a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z"/></svg>
                </span>
                <h3 class="mt-4 font-display text-lg font-bold text-navy-800">No supplies yet</h3>
                <p class="mt-1 text-sm text-navy-700/60">Supplies given to this customer will show here.</p>
            </div>
        @elseif ($tab === 'supplies')
            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-left text-sm">
                    <thead class="bg-navy-50 text-xs uppercase tracking-wide text-navy-700/70">
                        <tr>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Date</th>
                            <th scope="col" class="px-4 py-3.5 text-right font-semibold">Weight</th>
                            <th scope="col" class="px-4 py-3.5 text-right font-semibold">Rate</th>
                            <th scope="col" class="px-4 py-3.5 text-right font-semibold">Less</th>
                            <th scope="col" class="px-4 py-3.5 text-right font-semibold">Payment</th>
                            <th scope="col" class="px-4 py-3.5 text-right font-semibold">Paid</th>
                            <th scope="col" class="px-4 py-3.5 text-right font-semibold">Current remaining</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Status</th>
                            <th scope="col" class="px-4 py-3.5 text-center font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-navy-100">
                        @foreach ($items as $item)
                            @php
                                $status = $item->status();
                                [$statusLabel, $statusClass] = $statusStyles[$status];
                            @endphp
                            <tr class="transition-colors hover:bg-cream" data-payment="{{ json_encode($item->paymentData()) }}">
                                <td class="px-4 py-3.5 font-semibold text-navy-800">{{ $item->supply->supply_date->format('j M Y') }}</td>
                                <td class="px-4 py-3.5 text-right text-navy-800">{{ number_format($item->weight, 2) }} kg</td>
                                <td class="px-4 py-3.5 text-right text-navy-700">Rs {{ number_format($item->rate(), 2) }}</td>
                                <td class="px-4 py-3.5 text-right text-navy-700" title="{{ number_format($item->weight, 2) }} kg x Rs {{ number_format($item->less_amount, 2) }}">Rs {{ number_format($item->lessTotal(), 2) }}</td>
                                <td class="px-4 py-3.5 text-right font-semibold text-navy-800">Rs {{ number_format($item->payment(), 2) }}</td>
                                <td class="px-4 py-3.5 text-right text-emerald-600">Rs {{ number_format($item->paid_amount, 2) }}</td>
                                <td @class(['px-4 py-3.5 text-right font-semibold', 'text-comb-500' => $item->remaining() > 0, 'text-navy-700/50' => $item->remaining() == 0])>Rs {{ number_format($item->remaining(), 2) }}</td>
                                <td class="px-4 py-3.5">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusClass }}">{{ $statusLabel }}</span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center justify-center gap-0.5">
                                        @if ($status === \App\Models\SupplyItem::STATUS_PAID)
                                            <span title="Paid" class="rounded-xl p-1.5 text-emerald-600">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                                            </span>
                                        @else
                                            <button type="button" data-mark-paid title="Mark as paid" aria-label="Mark supply on {{ $item->supply->supply_date->format('j M Y') }} as paid"
                                                    class="rounded-xl p-1.5 text-navy-300 transition-colors hover:bg-emerald-50 hover:text-emerald-600 disabled:cursor-wait">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                                            </button>
                                        @endif
                                        <button type="button" data-edit-paid title="Edit payment" aria-label="Edit payment for supply on {{ $item->supply->supply_date->format('j M Y') }}"
                                                class="rounded-xl p-1.5 text-ember-600 transition-colors hover:bg-ember-300/20">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.9 3.6a2.1 2.1 0 0 1 3 3L8 18.5 4 20l1.5-4L16.9 3.6Z"/></svg>
                                        </button>
                                        <a href="{{ route('admin.supplies.show', $item->supply) }}" title="View supply" aria-label="View supply on {{ $item->supply->supply_date->format('j M Y') }}"
                                           class="rounded-xl p-1.5 text-navy-500 transition-colors hover:bg-navy-50 hover:text-navy-800">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($items->hasPages())
                <div class="border-t border-navy-100 px-5 py-4">
                    {{ $items->links() }}
                </div>
            @endif
        @elseif ($payments->isEmpty())
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path stroke-linecap="round" d="M6 9.5v5m12-5v5"/></svg>
                </span>
                <h3 class="mt-4 font-display text-lg font-bold text-navy-800">No other payments yet</h3>
                <p class="mt-1 text-sm text-navy-700/60">Payments added with the Add payment button will show here.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-left text-sm">
                    <thead class="bg-navy-50 text-xs uppercase tracking-wide text-navy-700/70">
                        <tr>
                            <th scope="col" class="px-4 py-3.5 font-semibold">#</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Date</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Time</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Paid towards</th>
                            <th scope="col" class="px-4 py-3.5 text-right font-semibold">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-navy-100">
                        @foreach ($payments as $payment)
                            <tr class="transition-colors hover:bg-cream">
                                <td class="px-4 py-3.5 text-navy-700/60">{{ $payments->total() - $payments->firstItem() - $loop->index + 1 }}</td>
                                <td class="px-4 py-3.5 font-semibold text-navy-800">{{ $payment->created_at->format('j M Y') }}</td>
                                <td class="px-4 py-3.5 text-navy-700">{{ $payment->created_at->format('g:i A') }}</td>
                                <td class="px-4 py-3.5 text-navy-700">
                                    @if ($payment->opening_amount == 0)
                                        Supplies
                                    @elseif ($payment->opening_amount == $payment->amount)
                                        Earlier remaining
                                    @else
                                        Supplies Rs {{ number_format($payment->amount - $payment->opening_amount, 2) }} &middot; Earlier remaining Rs {{ number_format($payment->opening_amount, 2) }}
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right font-semibold text-emerald-600">Rs {{ number_format($payment->amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($payments->hasPages())
                <div class="border-t border-navy-100 px-5 py-4">
                    {{ $payments->links() }}
                </div>
            @endif
        @endif
    </section>

    <dialog data-add-payment-modal aria-labelledby="add-payment-title"
            class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-3xl bg-white p-0 text-navy-800 shadow-2xl backdrop:bg-navy-900/60 backdrop:backdrop-blur-sm">
        <form data-add-payment-form action="{{ route('admin.customers.payments.store', $customer) }}" method="POST" novalidate class="p-6 sm:p-8">
            @csrf

            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 id="add-payment-title" class="font-display text-2xl font-bold">Add payment</h2>
                    <p class="mt-1 text-sm text-navy-700/60">Goes to the current remaining first, anything over that comes off the total remaining.</p>
                </div>
                <button type="button" data-close-add-payment aria-label="Close" class="rounded-full p-1.5 text-navy-300 hover:bg-navy-50 hover:text-navy-800">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>

            <div data-add-payment-alert role="alert" class="mt-5 hidden rounded-2xl border border-comb-500/30 bg-comb-500/10 px-4 py-3 text-sm font-medium text-comb-500"></div>

            <div class="mt-6">
                <label for="amount" class="text-sm font-semibold">Amount</label>
                <div class="relative">
                    <span class="pointer-events-none absolute bottom-0 left-4 top-2 flex items-center text-sm font-semibold text-navy-700/60">Rs</span>
                    <input id="amount" name="amount" type="number" inputmode="decimal" min="0" step="0.01" max="{{ $totals['total_remaining'] }}"
                           class="mt-2 w-full rounded-2xl border border-navy-100 py-3 pl-12 pr-4 outline-none transition focus:border-ember-500 focus:ring-4 focus:ring-ember-300/40" placeholder="0.00">
                </div>
                <p data-error="amount" class="mt-1.5 hidden text-sm text-comb-500"></p>
            </div>

            <dl class="mt-5 space-y-1.5 rounded-2xl bg-navy-50 px-4 py-3 text-sm">
                <div class="flex justify-between">
                    <dt class="text-navy-700/70">Current remaining</dt>
                    <dd class="font-semibold text-navy-800">Rs {{ number_format($totals['remaining'], 2) }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-navy-700/70">Total remaining</dt>
                    <dd class="font-semibold text-navy-800">Rs {{ number_format($totals['total_remaining'], 2) }}</dd>
                </div>
                <div class="flex justify-between border-t border-navy-100 pt-1.5">
                    <dt class="text-navy-700/70">Current remaining after</dt>
                    <dd class="font-semibold text-comb-500">Rs <span data-current-after>{{ number_format($totals['remaining'], 2) }}</span></dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-navy-700/70">Total remaining after</dt>
                    <dd class="font-semibold text-comb-500">Rs <span data-total-after>{{ number_format($totals['total_remaining'], 2) }}</span></dd>
                </div>
            </dl>

            <div class="mt-8 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button type="button" data-close-add-payment class="btn-ghost justify-center !py-3">Cancel</button>
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-emerald-600 px-7 py-3 font-semibold text-white transition-colors hover:bg-emerald-700 disabled:cursor-wait disabled:opacity-70">
                    <span data-add-payment-label>Add payment</span>
                </button>
            </div>
        </form>
    </dialog>

    <dialog data-paid-modal aria-labelledby="paid-modal-title"
            class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-3xl bg-white p-0 text-navy-800 shadow-2xl backdrop:bg-navy-900/60 backdrop:backdrop-blur-sm">
        <form data-paid-form method="POST" novalidate class="p-6 sm:p-8">
            @csrf
            @method('PUT')

            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 id="paid-modal-title" class="font-display text-2xl font-bold">Edit payment</h2>
                    <p data-paid-label class="mt-1 text-sm text-navy-700/60"></p>
                </div>
                <button type="button" data-close-paid aria-label="Close" class="rounded-full p-1.5 text-navy-300 hover:bg-navy-50 hover:text-navy-800">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>

            <div data-paid-alert role="alert" class="mt-5 hidden rounded-2xl border border-comb-500/30 bg-comb-500/10 px-4 py-3 text-sm font-medium text-comb-500"></div>

            <div class="mt-6">
                <label for="paid_amount" class="text-sm font-semibold">Total paid</label>
                <div class="relative">
                    <span class="pointer-events-none absolute bottom-0 left-4 top-2 flex items-center text-sm font-semibold text-navy-700/60">Rs</span>
                    <input id="paid_amount" name="paid_amount" type="number" inputmode="decimal" min="0" step="0.01"
                           class="mt-2 w-full rounded-2xl border border-navy-100 py-3 pl-12 pr-4 outline-none transition focus:border-ember-500 focus:ring-4 focus:ring-ember-300/40" placeholder="0.00">
                </div>
                <p data-error="paid_amount" class="mt-1.5 hidden text-sm text-comb-500"></p>
            </div>

            <dl class="mt-5 space-y-1.5 rounded-2xl bg-navy-50 px-4 py-3 text-sm">
                <div class="flex justify-between">
                    <dt class="text-navy-700/70">Payment</dt>
                    <dd class="font-semibold text-navy-800">Rs <span data-paid-payment>0.00</span></dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-navy-700/70">Remaining</dt>
                    <dd class="font-semibold text-comb-500">Rs <span data-paid-remaining>0.00</span></dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-navy-700/70">Status</dt>
                    <dd><span data-paid-status class="rounded-full px-2.5 py-0.5 text-xs font-semibold"></span></dd>
                </div>
            </dl>

            <div class="mt-8 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button type="button" data-close-paid class="btn-ghost justify-center !py-3">Cancel</button>
                <button type="submit" class="btn-primary justify-center disabled:cursor-wait disabled:opacity-70">
                    <span data-paid-submit>Save payment</span>
                </button>
            </div>
        </form>
    </dialog>

@endsection
