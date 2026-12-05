@php
    $inputClass = 'mt-2 w-full rounded-2xl border border-navy-100 px-4 py-3 outline-none transition focus:border-ember-500 focus:ring-4 focus:ring-ember-300/40';
    $prefixClass = 'pointer-events-none absolute bottom-0 top-2 flex items-center text-sm font-semibold text-navy-700/60';
@endphp

{{-- Add and edit share this modal, the script switches the title, URL and method --}}
<dialog data-record-modal aria-labelledby="supply-modal-title"
        class="m-auto w-[calc(100%-2rem)] max-w-2xl rounded-3xl bg-white p-0 text-navy-800 shadow-2xl backdrop:bg-navy-900/60 backdrop:backdrop-blur-sm">
    <form data-record-form action="{{ route('admin.supplies.store') }}" data-store-url="{{ route('admin.supplies.store') }}" method="POST" novalidate class="p-6 sm:p-8">
        @csrf
        <input type="hidden" name="_method" value="PUT" disabled data-method-field>

        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 id="supply-modal-title" data-modal-title class="font-display text-2xl font-bold">Add new supply</h2>
                <p data-modal-subtitle class="mt-1 text-sm text-navy-700/60"></p>
            </div>
            <button type="button" data-close-modal aria-label="Close" class="rounded-full p-1.5 text-navy-300 hover:bg-navy-50 hover:text-navy-800">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div data-form-alert role="alert" class="mt-5 hidden rounded-2xl border border-comb-500/30 bg-comb-500/10 px-4 py-3 text-sm font-medium text-comb-500"></div>

        <div class="mt-6 grid gap-5 sm:grid-cols-2">
            <div>
                <label for="supply_date" class="text-sm font-semibold">Date</label>
                <input id="supply_date" name="supply_date" type="date" data-today required class="{{ $inputClass }} cursor-pointer">
                <p data-error="supply_date" class="mt-1.5 hidden text-sm text-comb-500"></p>
            </div>

            <div>
                <label for="driver_name" class="text-sm font-semibold">Driver name</label>
                <input id="driver_name" name="driver_name" type="text" autocomplete="off" required maxlength="255" class="{{ $inputClass }}" placeholder="e.g. Imran">
                <p data-error="driver_name" class="mt-1.5 hidden text-sm text-comb-500"></p>
            </div>

            <div>
                <label for="supply_weight" class="text-sm font-semibold">Supply weight</label>
                <div class="relative">
                    <input id="supply_weight" name="supply_weight" type="number" inputmode="decimal" min="0" step="0.01" required class="{{ $inputClass }} !pr-12" placeholder="0.00">
                    <span class="{{ $prefixClass }} right-4">kg</span>
                </div>
                <p data-error="supply_weight" class="mt-1.5 hidden text-sm text-comb-500"></p>
            </div>

            <div>
                <label for="supply_rate" class="text-sm font-semibold">Supply rate</label>
                <div class="relative">
                    <span class="{{ $prefixClass }} left-4">Rs</span>
                    <input id="supply_rate" name="supply_rate" type="number" inputmode="decimal" min="0" step="0.01" required class="{{ $inputClass }} !pl-12" placeholder="0.00">
                </div>
                <p data-error="supply_rate" class="mt-1.5 hidden text-sm text-comb-500"></p>
            </div>

            <div>
                <label for="farmer_name" class="text-sm font-semibold">Farmer name</label>
                <input id="farmer_name" name="farmer_name" type="text" autocomplete="off" required maxlength="255" class="{{ $inputClass }}" placeholder="e.g. Rashid Farms">
                <p data-error="farmer_name" class="mt-1.5 hidden text-sm text-comb-500"></p>
            </div>

            <div>
                <label for="farmer_rate" class="text-sm font-semibold">Farmer rate</label>
                <div class="relative">
                    <span class="{{ $prefixClass }} left-4">Rs</span>
                    <input id="farmer_rate" name="farmer_rate" type="number" inputmode="decimal" min="0" step="0.01" required class="{{ $inputClass }} !pl-12" placeholder="0.00">
                </div>
                <p data-error="farmer_rate" class="mt-1.5 hidden text-sm text-comb-500"></p>
            </div>
        </div>

        <div class="mt-8 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <button type="button" data-close-modal class="btn-ghost justify-center !py-3">Cancel</button>
            <button type="submit" class="btn-primary justify-center disabled:cursor-wait disabled:opacity-70">
                <span data-submit-label>Save supply</span>
            </button>
        </div>
    </form>
</dialog>
