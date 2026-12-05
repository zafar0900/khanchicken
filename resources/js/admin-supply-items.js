import gsap from 'gsap';

const panel = document.querySelector('[data-item-panel]');
const form = panel.querySelector('[data-item-form]');
const itemsBox = document.querySelector('[data-items]');

const searchBox = form.querySelector('[data-search-box]');
const searchInput = form.querySelector('[data-customer-search]');
const results = form.querySelector('[data-search-results]');
const selectedBox = form.querySelector('[data-selected]');
const amounts = form.querySelector('[data-amounts]');
const submitButton = form.querySelector('[data-item-submit]');
const removeButton = form.querySelector('[data-remove-item]');
const cancelButton = panel.querySelector('[data-cancel-edit]');
const alertBox = panel.querySelector('[data-panel-alert]');

const supplyRate = parseFloat(panel.dataset.supplyRate);

let editing = null;
let found = [];
let searchTimer = null;
let pending = null;
let alertTimer = null;
let confirmingRemove = false;

const money = (value) => value.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

function updatePreview() {
    const weight = parseFloat(form.elements.weight.value) || 0;
    const less = parseFloat(form.elements.less_amount.value) || 0;
    const rate = supplyRate - less;

    form.querySelector('[data-preview-rate]').textContent = money(rate);
    form.querySelector('[data-preview-payment]').textContent = money(Math.round(weight * rate * 100) / 100);
}

function showAlert(message, success) {
    clearTimeout(alertTimer);
    alertBox.textContent = message;
    alertBox.setAttribute('role', success ? 'status' : 'alert');
    alertBox.classList.remove('hidden', 'bg-emerald-50', 'text-emerald-700', 'bg-comb-500/10', 'text-comb-500');
    alertBox.classList.add(...(success ? ['bg-emerald-50', 'text-emerald-700'] : ['bg-comb-500/10', 'text-comb-500']));

    if (success) alertTimer = setTimeout(() => alertBox.classList.add('hidden'), 4000);
}

function clearErrors() {
    alertBox.classList.add('hidden');
    form.querySelectorAll('[data-error]').forEach((el) => {
        el.textContent = '';
        el.classList.add('hidden');
    });
    form.querySelectorAll('input').forEach((input) => input.classList.remove('!border-comb-500'));
}

function showErrors(error) {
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

    showAlert(response?.data?.message ?? 'Something went wrong. Please try again.', false);
}

function toggle(el, show, display = 'block') {
    el.classList.toggle('hidden', !show);
    el.classList.toggle(display, show);
}

function closeResults() {
    results.classList.add('hidden');
    searchInput.setAttribute('aria-expanded', 'false');
}

function resetRemoveButton() {
    confirmingRemove = false;
    removeButton.textContent = 'Remove from this supply';
}

function resetPanel() {
    editing = null;
    form.reset();
    clearErrors();
    closeResults();
    resetRemoveButton();
    form.elements.customer_id.value = '';

    toggle(searchBox, true);
    toggle(selectedBox, false, 'flex');
    toggle(amounts, false);
    removeButton.classList.add('hidden');
    cancelButton.classList.add('hidden');
    panel.querySelector('[data-panel-title]').textContent = 'Add customer';
    submitButton.textContent = 'Save';
}

function showSelected(name, meta, canChange) {
    selectedBox.querySelector('[data-selected-name]').textContent = name;
    selectedBox.querySelector('[data-selected-meta]').textContent = meta;
    selectedBox.querySelector('[data-change-customer]').classList.toggle('hidden', !canChange);

    toggle(searchBox, false);
    toggle(selectedBox, true, 'flex');
    toggle(amounts, true);
    closeResults();
}

function pickCustomer(customer) {
    // Already in this supply, so open their row instead of adding them twice
    if (customer.item_id) {
        const row = itemsBox.querySelector(`[data-item-id="${customer.item_id}"]`);
        if (row) startEdit(JSON.parse(row.dataset.item));
        return;
    }

    clearErrors();
    form.elements.customer_id.value = customer.id;
    form.elements.weight.value = '';
    form.elements.less_amount.value = customer.less;
    showSelected(customer.name, `ID ${customer.code} · ${customer.phone}`, true);
    updatePreview();
    form.elements.weight.focus();
}

function startEdit(item) {
    resetPanel();
    editing = item;

    panel.querySelector('[data-panel-title]').textContent = 'Edit entry';
    submitButton.textContent = 'Update';
    removeButton.classList.remove('hidden');
    cancelButton.classList.remove('hidden');

    showSelected(item.customer, `ID ${item.code}`, false);
    form.elements.weight.value = item.weight;
    form.elements.less_amount.value = item.less;
    updatePreview();

    panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    form.elements.weight.focus();
}

function renderResults(customers) {
    found = customers;
    results.replaceChildren();

    if (customers.length === 0) {
        const empty = document.createElement('li');
        empty.className = 'px-4 py-3 text-sm text-navy-700/60';
        empty.textContent = 'No customers found';
        results.append(empty);
    }

    customers.forEach((customer) => {
        const item = document.createElement('li');
        item.setAttribute('role', 'option');

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'flex w-full items-center justify-between gap-2 px-4 py-2.5 text-left transition-colors hover:bg-cream focus:bg-cream focus:outline-none';
        button.addEventListener('click', () => pickCustomer(customer));

        const text = document.createElement('span');
        text.className = 'min-w-0';

        const name = document.createElement('span');
        name.className = 'block truncate text-sm font-semibold text-navy-800';
        name.textContent = customer.name;

        const meta = document.createElement('span');
        meta.className = 'block truncate font-mono text-xs text-navy-700/60';
        meta.textContent = `${customer.code} · ${customer.phone}`;

        text.append(name, meta);
        button.append(text);

        if (customer.item_id) {
            const badge = document.createElement('span');
            badge.className = 'shrink-0 rounded-full bg-navy-50 px-2 py-0.5 text-xs font-semibold text-navy-700';
            badge.textContent = 'Added';
            button.append(badge);
        }

        item.append(button);
        results.append(item);
    });

    results.classList.remove('hidden');
    searchInput.setAttribute('aria-expanded', 'true');
}

async function searchCustomers() {
    const search = searchInput.value.trim();

    pending?.abort();
    if (search === '') {
        closeResults();
        return;
    }

    const controller = new AbortController();
    pending = controller;

    try {
        const { data } = await window.axios.get(panel.dataset.searchUrl, { params: { search }, signal: controller.signal });
        renderResults(data.customers);
    } catch (error) {
        if (!window.axios.isCancel(error)) showAlert('Could not search customers. Please try again.', false);
    }
}

function applyResult(data) {
    itemsBox.innerHTML = data.html;
    panel.querySelector('[data-remaining]').textContent = money(data.remaining_weight);
    resetPanel();
    showAlert(data.message, true);
}

searchInput.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(searchCustomers, 250);
});

searchInput.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeResults();

    if (event.key === 'Enter') {
        event.preventDefault();
        if (found.length && !results.classList.contains('hidden')) pickCustomer(found[0]);
    }

    if (event.key === 'ArrowDown' && !results.classList.contains('hidden')) {
        event.preventDefault();
        results.querySelector('button')?.focus();
    }
});

results.addEventListener('keydown', (event) => {
    const buttons = [...results.querySelectorAll('button')];
    const index = buttons.indexOf(document.activeElement);

    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        const next = event.key === 'ArrowDown' ? index + 1 : index - 1;
        (buttons[next] ?? searchInput).focus();
    }

    if (event.key === 'Escape') {
        closeResults();
        searchInput.focus();
    }
});

document.addEventListener('click', (event) => {
    if (!searchBox.contains(event.target)) closeResults();
});

form.elements.weight.addEventListener('input', updatePreview);
form.elements.less_amount.addEventListener('input', updatePreview);

form.querySelector('[data-change-customer]').addEventListener('click', () => {
    resetPanel();
    searchInput.focus();
});

cancelButton.addEventListener('click', resetPanel);

itemsBox.addEventListener('click', (event) => {
    const button = event.target.closest('[data-edit-item]');
    if (button) startEdit(JSON.parse(button.closest('[data-item]').dataset.item));
});

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearErrors();

    const payload = new FormData(form);
    if (editing) payload.append('_method', 'PUT');

    const label = submitButton.textContent;
    submitButton.disabled = true;
    submitButton.textContent = 'Saving...';

    try {
        const { data } = await window.axios.post(editing ? editing.update_url : panel.dataset.storeUrl, payload);
        applyResult(data);
    } catch (error) {
        showErrors(error);
    } finally {
        submitButton.disabled = false;
        if (submitButton.textContent === 'Saving...') submitButton.textContent = label;
    }
});

// Ask for a second click instead of a popup, the entry is easy to add back
removeButton.addEventListener('click', async () => {
    if (!confirmingRemove) {
        confirmingRemove = true;
        removeButton.textContent = 'Click again to remove';
        return;
    }

    removeButton.disabled = true;

    try {
        const { data } = await window.axios.delete(editing.delete_url);
        applyResult(data);
    } catch (error) {
        showErrors(error);
        resetRemoveButton();
    } finally {
        removeButton.disabled = false;
    }
});

const expireModal = document.querySelector('[data-expire-modal]');
const expireForm = expireModal.querySelector('[data-expire-form]');
const expireAlert = expireModal.querySelector('[data-expire-alert]');
const expireError = expireModal.querySelector('[data-error="expired_weight"]');
const expireInput = expireForm.elements.expired_weight;
const expireLabel = expireForm.querySelector('[data-expire-label]');

function closeExpire() {
    gsap.to(expireModal, { y: 16, opacity: 0, duration: 0.2, ease: 'power2.in', onComplete: () => expireModal.close() });
}

function openExpire() {
    expireForm.reset();
    expireAlert.classList.add('hidden');
    expireError.classList.add('hidden');
    expireInput.classList.remove('!border-comb-500');

    expireModal.showModal();
    gsap.fromTo(expireModal, { y: 24, opacity: 0, scale: 0.97 }, { y: 0, opacity: 1, scale: 1, duration: 0.35, ease: 'power3.out' });
    expireInput.focus();
    expireInput.select();
}

// The edit button in the red block is swapped out after each save, so listen on the page
document.addEventListener('click', (event) => {
    if (event.target.closest('[data-open-expire]')) openExpire();
});

expireModal.querySelectorAll('[data-close-expire]').forEach((button) => button.addEventListener('click', closeExpire));
expireModal.addEventListener('click', (event) => {
    if (event.target === expireModal) closeExpire();
});

expireForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    expireAlert.classList.add('hidden');
    expireError.classList.add('hidden');
    expireInput.classList.remove('!border-comb-500');

    const submit = expireForm.querySelector('button[type="submit"]');
    submit.disabled = true;
    expireLabel.textContent = 'Saving...';

    try {
        const { data } = await window.axios.post(expireForm.action, new FormData(expireForm));

        document.querySelector('[data-expired-box]').innerHTML = data.html;
        panel.querySelector('[data-remaining]').textContent = money(data.remaining_weight);
        expireInput.defaultValue = data.expired_weight > 0 ? data.expired_weight : '';

        closeExpire();
        showAlert(data.message, true);
    } catch (error) {
        const response = error.response;

        if (response?.status === 422 && response.data.errors?.expired_weight) {
            expireError.textContent = response.data.errors.expired_weight[0];
            expireError.classList.remove('hidden');
            expireInput.classList.add('!border-comb-500');
        } else {
            expireAlert.textContent = response?.data?.message ?? 'Something went wrong. Please try again.';
            expireAlert.classList.remove('hidden');
        }
    } finally {
        submit.disabled = false;
        expireLabel.textContent = 'Save';
    }
});
