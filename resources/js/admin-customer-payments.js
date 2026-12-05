import gsap from 'gsap';

const modal = document.querySelector('[data-paid-modal]');
const form = modal.querySelector('[data-paid-form]');
const input = form.elements.paid_amount;
const alertBox = modal.querySelector('[data-paid-alert]');
const errorBox = modal.querySelector('[data-error="paid_amount"]');
const submitButton = form.querySelector('button[type="submit"]');
const submitLabel = form.querySelector('[data-paid-submit]');
const statusBadge = modal.querySelector('[data-paid-status]');

const statuses = {
    paid: ['Paid', 'bg-emerald-50 text-emerald-700'],
    pending: ['Pending', 'bg-ember-300/30 text-ember-600'],
    unpaid: ['Unpaid', 'bg-comb-500/10 text-comb-500'],
};

let current = null;

const money = (value) => value.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

function statusFor(paid, payment) {
    if (paid >= payment) return 'paid';
    return paid > 0 ? 'pending' : 'unpaid';
}

function updatePreview() {
    const paid = parseFloat(input.value) || 0;
    const [label, classes] = statuses[statusFor(paid, current.payment)];

    modal.querySelector('[data-paid-remaining]').textContent = money(Math.max(current.payment - paid, 0));
    statusBadge.textContent = label;
    statusBadge.className = `rounded-full px-2.5 py-0.5 text-xs font-semibold ${classes}`;
}

function clearErrors() {
    alertBox.classList.add('hidden');
    errorBox.classList.add('hidden');
    input.classList.remove('!border-comb-500');
}

function showError(error, fallback) {
    const response = error.response;
    const message = response?.data?.errors?.paid_amount?.[0];

    if (message) {
        errorBox.textContent = message;
        errorBox.classList.remove('hidden');
        input.classList.add('!border-comb-500');
        return;
    }

    fallback(response?.data?.message ?? 'Something went wrong. Please try again.');
}

function openModal(payment) {
    current = payment;
    form.action = payment.paid_url;
    clearErrors();

    modal.querySelector('[data-paid-label]').textContent = payment.label;
    modal.querySelector('[data-paid-payment]').textContent = money(payment.payment);
    input.max = payment.payment;
    input.value = payment.paid > 0 ? payment.paid : '';
    updatePreview();

    modal.showModal();
    gsap.fromTo(modal, { y: 24, opacity: 0, scale: 0.97 }, { y: 0, opacity: 1, scale: 1, duration: 0.35, ease: 'power3.out' });
    input.focus();
    input.select();
}

function closeModal() {
    gsap.to(modal, { y: 16, opacity: 0, duration: 0.2, ease: 'power2.in', onComplete: () => modal.close() });
}

modal.querySelectorAll('[data-close-paid]').forEach((button) => button.addEventListener('click', closeModal));
modal.addEventListener('click', (event) => {
    if (event.target === modal) closeModal();
});

input.addEventListener('input', updatePreview);

document.addEventListener('click', async (event) => {
    const row = event.target.closest('[data-payment]');
    if (!row) return;

    const payment = JSON.parse(row.dataset.payment);

    if (event.target.closest('[data-edit-paid]')) openModal(payment);

    const tick = event.target.closest('[data-mark-paid]');
    if (!tick) return;

    tick.disabled = true;

    try {
        const { data } = await window.axios.put(payment.mark_paid_url);
        window.location.href = data.redirect_url;
    } catch (error) {
        tick.disabled = false;
        showError(error, (message) => window.alert(message));
    }
});

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearErrors();

    submitButton.disabled = true;
    submitLabel.textContent = 'Saving...';

    try {
        const { data } = await window.axios.post(form.action, new FormData(form));
        window.location.href = data.redirect_url;
    } catch (error) {
        showError(error, (message) => {
            alertBox.textContent = message;
            alertBox.classList.remove('hidden');
        });
        submitButton.disabled = false;
        submitLabel.textContent = 'Save payment';
    }
});

const addModal = document.querySelector('[data-add-payment-modal]');
const addForm = addModal.querySelector('[data-add-payment-form]');
const amountInput = addForm.elements.amount;
const addAlert = addModal.querySelector('[data-add-payment-alert]');
const amountError = addModal.querySelector('[data-error="amount"]');
const addLabel = addForm.querySelector('[data-add-payment-label]');
const openAddButton = document.querySelector('[data-open-add-payment]');
const currentRemaining = parseFloat(openAddButton.dataset.current);
const totalRemaining = parseFloat(openAddButton.dataset.total);

// Supplies are paid off first, so the current remaining drops before the rest of the total does
function showAfter(amount) {
    addModal.querySelector('[data-current-after]').textContent = money(Math.max(currentRemaining - amount, 0));
    addModal.querySelector('[data-total-after]').textContent = money(Math.max(totalRemaining - amount, 0));
}

function clearAddErrors() {
    addAlert.classList.add('hidden');
    amountError.classList.add('hidden');
    amountInput.classList.remove('!border-comb-500');
}

function closeAddModal() {
    gsap.to(addModal, { y: 16, opacity: 0, duration: 0.2, ease: 'power2.in', onComplete: () => addModal.close() });
}

openAddButton.addEventListener('click', () => {
    addForm.reset();
    clearAddErrors();
    showAfter(0);

    addModal.showModal();
    gsap.fromTo(addModal, { y: 24, opacity: 0, scale: 0.97 }, { y: 0, opacity: 1, scale: 1, duration: 0.35, ease: 'power3.out' });
    amountInput.focus();
});

addModal.querySelectorAll('[data-close-add-payment]').forEach((button) => button.addEventListener('click', closeAddModal));
addModal.addEventListener('click', (event) => {
    if (event.target === addModal) closeAddModal();
});

amountInput.addEventListener('input', () => {
    const amount = parseFloat(amountInput.value) || 0;
    const over = amount > totalRemaining;

    showAfter(amount);
    amountInput.classList.toggle('!border-comb-500', over);
    amountError.textContent = over ? `Payment can't be more than the total remaining Rs ${money(totalRemaining)}.` : '';
    amountError.classList.toggle('hidden', !over);
});

addForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearAddErrors();

    const submit = addForm.querySelector('button[type="submit"]');
    submit.disabled = true;
    addLabel.textContent = 'Saving...';

    try {
        const { data } = await window.axios.post(addForm.action, new FormData(addForm));
        window.location.href = data.redirect_url;
    } catch (error) {
        const response = error.response;
        const message = response?.data?.errors?.amount?.[0];

        if (message) {
            amountError.textContent = message;
            amountError.classList.remove('hidden');
            amountInput.classList.add('!border-comb-500');
        } else {
            addAlert.textContent = response?.data?.message ?? 'Something went wrong. Please try again.';
            addAlert.classList.remove('hidden');
        }

        submit.disabled = false;
        addLabel.textContent = 'Add payment';
    }
});
