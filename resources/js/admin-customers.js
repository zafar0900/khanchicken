import gsap from 'gsap';

const formModal = document.querySelector('[data-customer-modal]');
const deleteModal = document.querySelector('[data-delete-modal]');

const form = formModal.querySelector('[data-customer-form]');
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

function openForm(customer = null) {
    form.reset();
    clearErrors();
    current = customer;

    const editing = customer !== null;

    form.action = editing ? customer.update_url : form.dataset.storeUrl;
    methodField.disabled = !editing;
    formModal.querySelector('[data-modal-title]').textContent = editing ? 'Edit customer' : 'Add customer';
    formModal.querySelector('[data-modal-subtitle]').textContent = editing
        ? `Customer ID ${customer.code}. The login email stays the same.`
        : 'Customer ID, email and an 8 digit password are created automatically.';
    submitLabel.textContent = editing ? 'Update customer' : 'Save customer';

    if (editing) {
        form.elements.name.value = customer.name;
        form.elements.phone.value = customer.phone;
        form.elements.remaining_payment.value = customer.remaining;
        form.elements.less_amount.value = customer.less;
    }

    openModal(formModal);
    form.elements.name.focus();
}

function openDelete(customer) {
    current = customer;
    deleteAlert.classList.add('hidden');
    deleteModal.querySelector('[data-delete-name]').textContent = `${customer.name} (${customer.code})`;
    openModal(deleteModal);
}

// Only the list page has the add button, the view page just edits and deletes
document.querySelector('[data-open-customer-modal]')?.addEventListener('click', () => openForm());

// One listener for the whole page so rows swapped in by the live search work too
document.addEventListener('click', (event) => {
    const button = event.target.closest('button[data-action]');
    const holder = button?.closest('[data-customer]');
    if (!holder) return;

    const customer = JSON.parse(holder.dataset.customer);

    if (button.dataset.action === 'edit') openForm(customer);
    if (button.dataset.action === 'delete') openDelete(customer);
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

const filterForm = document.querySelector('[data-filter-form]');
const results = document.querySelector('[data-results]');
const clearLink = document.querySelector('[data-clear-filters]');

let searchTimer = null;
let pending = null;

async function refreshResults() {
    const params = new URLSearchParams();
    const search = filterForm.elements.search.value.trim();
    const sort = filterForm.elements.sort.value;

    if (search !== '') params.set('search', search);
    if (sort !== 'newest') params.set('sort', sort);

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

if (filterForm) {
    filterForm.elements.search.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(refreshResults, 300);
    });

    filterForm.elements.sort.addEventListener('change', refreshResults);

    filterForm.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(searchTimer);
        refreshResults();
    });

    clearLink.addEventListener('click', (event) => {
        event.preventDefault();
        filterForm.elements.search.value = '';
        filterForm.elements.sort.value = 'newest';
        refreshResults();
        filterForm.elements.search.focus();
    });
}
