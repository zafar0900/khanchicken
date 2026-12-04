<dialog data-delete-modal aria-labelledby="delete-modal-title"
        class="m-auto w-[calc(100%-2rem)] max-w-md rounded-3xl bg-white p-0 text-navy-800 shadow-2xl backdrop:bg-navy-900/60 backdrop:backdrop-blur-sm">
    <div class="p-6 text-center sm:p-8">
        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-comb-500/10 text-comb-500">
            <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12M9 7V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3"/></svg>
        </span>
        <h2 id="delete-modal-title" class="mt-5 font-display text-2xl font-bold">Delete customer?</h2>
        <p class="mt-2 text-sm text-navy-700/70">
            <span data-delete-name class="font-semibold text-navy-800"></span> and their login will be removed for good. This can't be undone.
        </p>

        <div data-delete-alert role="alert" class="mt-5 hidden rounded-2xl border border-comb-500/30 bg-comb-500/10 px-4 py-3 text-sm font-medium text-comb-500"></div>

        <div class="mt-8 flex flex-col-reverse gap-3 sm:flex-row sm:justify-center">
            <button type="button" data-close-modal class="btn-ghost justify-center !py-3">Cancel</button>
            <button type="button" data-confirm-delete class="inline-flex items-center justify-center gap-2 rounded-full bg-comb-500 px-7 py-3.5 font-semibold text-white transition-colors hover:bg-red-700 disabled:cursor-wait disabled:opacity-70">
                Yes, delete
            </button>
        </div>
    </div>
</dialog>
