@php
    $inputClass = 'mt-2 w-full rounded-2xl border border-navy-100 px-4 py-3 outline-none transition focus:border-ember-500 focus:ring-4 focus:ring-ember-300/40';
@endphp

{{-- Add and edit share this modal, the script switches the title, URL and method --}}
<dialog data-customer-modal aria-labelledby="customer-modal-title"
        class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-3xl bg-white p-0 text-navy-800 shadow-2xl backdrop:bg-navy-900/60 backdrop:backdrop-blur-sm">
    <form data-customer-form action="{{ route('admin.customers.store') }}" data-store-url="{{ route('admin.customers.store') }}" method="POST" novalidate class="p-6 sm:p-8">
        @csrf
        <input type="hidden" name="_method" value="PUT" disabled data-method-field>

        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 id="customer-modal-title" data-modal-title class="font-display text-2xl font-bold">Add customer</h2>
                <p data-modal-subtitle class="mt-1 text-sm text-navy-700/60">Customer ID, email and an 8 digit password are created automatically.</p>
            </div>
            <button type="button" data-close-modal aria-label="Close" class="rounded-full p-1.5 text-navy-300 hover:bg-navy-50 hover:text-navy-800">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div data-form-alert role="alert" class="mt-5 hidden rounded-2xl border border-comb-500/30 bg-comb-500/10 px-4 py-3 text-sm font-medium text-comb-500"></div>

        <div class="mt-6 space-y-5">
            <div>
                <label for="name" class="text-sm font-semibold">Customer name</label>
                <input id="name" name="name" type="text" autocomplete="off" required maxlength="255" class="{{ $inputClass }}" placeholder="e.g. Ahmed Khan">
                <p data-error="name" class="mt-1.5 hidden text-sm text-comb-500"></p>
            </div>

            <div>
                <label for="phone" class="text-sm font-semibold">Phone</label>
                <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="off" required maxlength="20" class="{{ $inputClass }}" placeholder="e.g. 0300 1234567">
                <p data-error="phone" class="mt-1.5 hidden text-sm text-comb-500"></p>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="remaining_payment" class="text-sm font-semibold">Remaining payment</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute bottom-0 left-4 top-2 flex items-center text-sm font-semibold text-navy-700/60">Rs</span>
                        <input id="remaining_payment" name="remaining_payment" type="number" inputmode="decimal" min="0" step="0.01" required class="{{ $inputClass }} !pl-12" placeholder="0.00">
                    </div>
                    <p data-error="remaining_payment" class="mt-1.5 hidden text-sm text-comb-500"></p>
                </div>

                <div>
                    <label for="less_amount" class="text-sm font-semibold">Less</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute bottom-0 left-4 top-2 flex items-center text-sm font-semibold text-navy-700/60">Rs</span>
                        <input id="less_amount" name="less_amount" type="number" inputmode="decimal" min="0" step="0.01" value="0" class="{{ $inputClass }} !pl-12">
                    </div>
                    <p data-error="less_amount" class="mt-1.5 hidden text-sm text-comb-500"></p>
                </div>
            </div>
        </div>

        <div class="mt-8 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <button type="button" data-close-modal class="btn-ghost justify-center !py-3">Cancel</button>
            <button type="submit" class="btn-primary justify-center disabled:cursor-wait disabled:opacity-70">
                <span data-submit-label>Save customer</span>
            </button>
        </div>
    </form>
</dialog>
