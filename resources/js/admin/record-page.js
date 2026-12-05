import gsap from 'gsap';

// Shared add / edit / delete modals and live filtering for the admin list pages.
// Each page passes its own text and tells us how to fill the form for a record.
export function initRecordPage({ titles, submitLabels, subtitle, fill, deleteLabel }) {
    const formModal = document.querySelector('[data-record-modal]');
    const deleteModal = document.querySelector('[data-delete-modal]');

    const form = formModal.querySelector('[data-record-form]');
    const methodField = form.querySelector('[data-method-field]');
    const alertBox = form.querySelector('[data-form-alert]');
    const submitButton = form.querySelector('button[type="submit"]');
    const submitLabel = form.querySelector('[data-submit-label]');

    const confirmDelete = deleteModal.querySelector('[data-confirm-delete]');
    const deleteAlert = deleteModal.querySelector('[data-delete-alert]');

    let current = null;

    function openModal(modal) {
        modal.showModal();
        gsap.fromTo(modal, { y: 24, opacity: 0, scale: 0.97 }, { y: 0, opacity: 1, scale: 1, duration: 0.35, ease: 'power3.out' });
    }

    function closeModal(modal) {
        gsap.to(modal, { y: 16, opacity: 0, duration: 0.2, ease: 'power2.in', onComplete: () => modal.close() });
    }

    [formModal, deleteModal].forEach((modal) => {
        modal.querySelectorAll('[data-close-modal]').forEach((button) => button.addEventListener('click', () => closeModal(modal)));

        // Clicking the dark backdrop closes the modal, clicks inside it don't
        modal.addEventListener('click', (event) => {
            if (event.target === modal) closeModal(modal);
        });
    });

    function clearErrors() {
        alertBox.classList.add('hidden');
        form.querySelectorAll('[data-error]').forEach((el) => {
            el.textContent = '';
            el.classList.add('hidden');
        });
        form.querySelectorAll('input').forEach((input) => input.classList.remove('!border-comb-500'));
    }

    function showErrors(error, fallbackBox) {
        const response = error.response;

        if (response?.status === 422 && response.data.errors) {
            Object.entries(response.data.errors).forEach(([field, messages]) => {
                const el = form.querySelector(`[data-error="${field}"]`);
                if (el) {
                    el.textContent = messages[0];
                    el.classList.remove('hidden');
                }
                form.querySelector(`[name="${field}"]`)?.classList.add('!border-comb-500');
            });
            return;
        }

        fallbackBox.textContent = response?.data?.message ?? 'Something went wrong. Please try again.';
        fallbackBox.classList.remove('hidden');
    }

    function openForm(record = null) {
        form.reset();
        clearErrors();
        current = record;

        const editing = record !== null;

        form.action = editing ? record.update_url : form.dataset.storeUrl;
        methodField.disabled = !editing;
        formModal.querySelector('[data-modal-title]').textContent = editing ? titles.edit : titles.add;
        formModal.querySelector('[data-modal-subtitle]').textContent = subtitle(record);
        submitLabel.textContent = editing ? submitLabels.edit : submitLabels.add;

        // The admin's own date, not the server's, so late night entries land on the right day
        form.querySelectorAll('[data-today]').forEach((input) => {
            input.value = today();
        });

        if (editing) fill(form, record);

        openModal(formModal);
        form.querySelector('input:not([type="hidden"])')?.focus();
    }

    function openDelete(record) {
        current = record;
        deleteAlert.classList.add('hidden');
        deleteModal.querySelector('[data-delete-name]').textContent = deleteLabel(record);
        openModal(deleteModal);
    }

    document.querySelector('[data-open-record-modal]')?.addEventListener('click', () => openForm());

    // One listener for the whole page so rows swapped in by the live search work too
    document.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-action]');
        const holder = button?.closest('[data-record]');
        if (!holder) return;

        const record = JSON.parse(holder.dataset.record);

        if (button.dataset.action === 'edit') openForm(record);
        if (button.dataset.action === 'delete') openDelete(record);
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearErrors();

        const label = submitLabel.textContent;
        submitButton.disabled = true;
        submitLabel.textContent = 'Saving...';

        try {
            const { data } = await window.axios.post(form.action, new FormData(form));
            window.location.href = data.redirect_url;
        } catch (error) {
            showErrors(error, alertBox);
            submitButton.disabled = false;
            submitLabel.textContent = label;
        }
    });

    confirmDelete.addEventListener('click', async () => {
        confirmDelete.disabled = true;
        deleteAlert.classList.add('hidden');

        try {
            const { data } = await window.axios.delete(current.delete_url);
            window.location.href = data.redirect_url;
        } catch (error) {
            showErrors(error, deleteAlert);
            confirmDelete.disabled = false;
        }
    });

    initLiveFilters();
}

function today() {
    const now = new Date();
    const pad = (value) => String(value).padStart(2, '0');

    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
}

// Filter fields carry data-default when their resting value isn't empty, like a sort select
function initLiveFilters() {
    const filterForm = document.querySelector('[data-filter-form]');
    if (!filterForm) return;

    const results = document.querySelector('[data-results]');
    const clearLink = filterForm.querySelector('[data-clear-filters]');
    const fields = [...filterForm.elements].filter((field) => field.name);
    const defaultOf = (field) => field.dataset.default ?? '';

    let searchTimer = null;
    let pending = null;

    async function refreshResults() {
        const params = new URLSearchParams();

        fields.forEach((field) => {
            const value = field.value.trim();
            if (value !== defaultOf(field)) params.set(field.name, value);
        });

        const url = `${filterForm.action}${params.size ? `?${params}` : ''}`;

        // Drop the previous request so a slow answer can't overwrite a newer one
        pending?.abort();
        const controller = new AbortController();
        pending = controller;
        results.classList.add('opacity-50');

        try {
            const response = await fetch(url, { signal: controller.signal, headers: { Accept: 'text/html' } });
            const html = await response.text();
            const fresh = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-results]');

            results.innerHTML = fresh.innerHTML;
            clearLink.classList.toggle('hidden', params.size === 0);
            history.replaceState(null, '', url);
        } catch (error) {
            if (error.name !== 'AbortError') window.location.href = url;
        } finally {
            if (pending === controller) results.classList.remove('opacity-50');
        }
    }

    fields.forEach((field) => {
        if (field.type === 'search') {
            field.addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(refreshResults, 300);
            });
        } else {
            field.addEventListener('change', refreshResults);
        }
    });

    filterForm.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(searchTimer);
        refreshResults();
    });

    clearLink.addEventListener('click', (event) => {
        event.preventDefault();
        fields.forEach((field) => {
            field.value = defaultOf(field);
        });
        refreshResults();
        filterForm.querySelector('[type="search"]')?.focus();
    });
}
