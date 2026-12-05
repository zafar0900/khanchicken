@use('App\Support\Format')

@if ($supply->expired_weight > 0)
    <div class="flex shrink-0 items-center justify-between gap-4 rounded-2xl bg-comb-500/10 px-4 py-2 ring-1 ring-comb-500/20">
        <div>
            <p class="text-xs font-semibold text-comb-500/80">Expired supply</p>
            <p class="font-display text-lg font-bold leading-tight text-comb-500">{{ Format::weight($supply->expired_weight) }}</p>
            <p class="text-[11px] font-semibold leading-[14px] text-comb-500" title="{{ Format::weight($supply->expired_weight) }} at {{ Format::money($supply->supply_rate) }} per kg">{{ Format::money($supply->expiredAmount()) }}</p>
        </div>
        <button type="button" data-open-expire title="Edit expired weight" aria-label="Edit expired weight"
                class="rounded-xl p-1.5 text-comb-500 transition-colors hover:bg-comb-500/10">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.9 3.6a2.1 2.1 0 0 1 3 3L8 18.5 4 20l1.5-4L16.9 3.6Z"/></svg>
        </button>
    </div>
@endif
