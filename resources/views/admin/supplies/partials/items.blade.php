@if ($items->isEmpty())
    <div class="px-6 py-16 text-center">
        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-ember-300/30 text-ember-600">
            <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1m11-12a4 4 0 1 1-8 0 4 4 0 0 1 8 0Zm5 0v6m3-3h-6"/></svg>
        </span>
        <h3 class="mt-4 font-display text-lg font-bold text-navy-800">No customers in this supply yet</h3>
        <p class="mt-1 text-sm text-navy-700/60">Search a customer on the right to add their weight.</p>
    </div>
@else
    <div class="overflow-x-auto">
        <table class="w-full whitespace-nowrap text-left text-sm">
            <thead class="bg-navy-50 text-xs uppercase tracking-wide text-navy-700/70">
                <tr>
                    <th scope="col" class="px-5 py-3.5 font-semibold">Customer</th>
                    <th scope="col" class="px-5 py-3.5 text-right font-semibold">Weight</th>
                    <th scope="col" class="px-5 py-3.5 text-right font-semibold">Payment</th>
                    <th scope="col" class="px-5 py-3.5 text-center font-semibold">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-navy-100">
                @foreach ($items as $item)
                    <tr class="transition-colors hover:bg-cream" data-item-id="{{ $item->id }}" data-item="{{ json_encode($item->editData()) }}">
                        <td class="px-5 py-3.5">
                            <span class="font-semibold text-navy-800">{{ $item->customer->user->name }}</span>
                            <span class="ml-1.5 font-mono text-xs text-navy-700/50">{{ $item->customer->customer_code }}</span>
                        </td>
                        <td class="px-5 py-3.5 text-right text-navy-800">{{ number_format($item->weight, 2) }} kg</td>
                        <td class="px-5 py-3.5 text-right font-semibold text-navy-800">Rs {{ number_format($item->payment(), 2) }}</td>
                        <td class="px-5 py-3.5 text-center">
                            <button type="button" data-edit-item title="Edit" aria-label="Edit {{ $item->customer->user->name }}"
                                    class="rounded-xl p-1.5 text-ember-600 transition-colors hover:bg-ember-300/20">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.9 3.6a2.1 2.1 0 0 1 3 3L8 18.5 4 20l1.5-4L16.9 3.6Z"/></svg>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="border-t-2 border-navy-100 bg-navy-50/60 font-semibold text-navy-800">
                <tr>
                    <td class="px-5 py-3.5">Total ({{ $items->count() }})</td>
                    <td class="px-5 py-3.5 text-right">{{ number_format($totalWeight, 2) }} kg</td>
                    <td class="px-5 py-3.5 text-right">Rs {{ number_format($totalPayment, 2) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
@endif
