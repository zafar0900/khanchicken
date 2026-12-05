import gsap from 'gsap';
import { createAnalyticsChart, createLoader, fillTable } from './admin/analytics-chart';
import { money, weight } from './admin/format';

const chartElement = document.querySelector('[data-chart]');
const form = document.querySelector('[data-analytics-filters]');
const errorBox = document.querySelector('[data-filter-error]');
const tableBody = document.querySelector('[data-table-body]');

const chart = createAnalyticsChart(chartElement, {
    series: [
        { key: 'sales', label: 'Sales', color: 'var(--color-navy-500)' },
        { key: 'expired_amount', label: 'Expire payment', color: 'var(--color-comb-500)' },
        { key: 'paid', label: 'Received', color: 'var(--color-emerald-600)' },
    ],
    details: [
        { label: 'Supply weight', value: (bucket) => weight(bucket.weight) },
        { label: 'Expired', value: (bucket) => weight(bucket.expired) },
        { label: 'Total less', value: (bucket) => money(bucket.less) },
    ],
});

function render(analytics) {
    form.range.value = analytics.range;
    form.from.value = analytics.from;
    form.to.value = analytics.to;
    document.querySelector('[data-period]').textContent = analytics.period;

    ['weight', 'expired'].forEach((key) => {
        document.querySelector(`[data-stat="${key}"]`).textContent = weight(analytics.totals[key]);
    });
    ['supply_amount', 'expired_amount', 'less', 'sales', 'paid'].forEach((key) => {
        document.querySelector(`[data-stat="${key}"]`).textContent = money(analytics.totals[key]);
    });
    document.querySelector('[data-stat="remaining"]').textContent = money(analytics.remaining);
    document.querySelector('[data-stat="total_remaining"]').textContent = money(analytics.total_remaining);

    fillTable(tableBody, analytics.buckets, [
        (bucket) => weight(bucket.weight),
        (bucket) => money(bucket.supply_amount),
        (bucket) => weight(bucket.expired),
        (bucket) => money(bucket.expired_amount),
        (bucket) => money(bucket.less),
        (bucket) => money(bucket.sales),
        (bucket) => money(bucket.paid),
    ]);
    chart.render(analytics);
}

const load = createLoader(chartElement, render);

async function apply(params) {
    errorBox.classList.add('hidden');

    try {
        await load(`${form.action}?${new URLSearchParams(params)}`);
    } catch (error) {
        const errors = error.data?.errors;
        errorBox.textContent = errors ? Object.values(errors)[0][0] : 'Could not load analytics. Please try again.';
        errorBox.classList.remove('hidden');
    }
}

// A preset ignores the dates, the server sends back the dates it covers
form.range.addEventListener('change', () => {
    if (form.range.value === 'custom') {
        form.from.focus();
        return;
    }
    apply({ range: form.range.value });
});

// Picking a date switches to date wise once both ends are set
[form.from, form.to].forEach((input) => input.addEventListener('change', () => {
    form.range.value = 'custom';
    if (form.from.value && form.to.value) apply({ from: form.from.value, to: form.to.value });
}));

form.addEventListener('submit', (event) => {
    event.preventDefault();
    if (form.from.value && form.to.value) apply({ from: form.from.value, to: form.to.value });
});

render(JSON.parse(document.querySelector('[data-analytics]').textContent));

const resetModal = document.querySelector('[data-reset-modal]');
const resetForm = resetModal.querySelector('[data-reset-form]');
const resetAlert = resetModal.querySelector('[data-reset-alert]');
const resetButton = resetForm.querySelector('button[type="submit"]');

function closeReset() {
    gsap.to(resetModal, { y: 16, opacity: 0, duration: 0.2, ease: 'power2.in', onComplete: () => resetModal.close() });
}

document.querySelector('[data-open-reset]').addEventListener('click', () => {
    resetForm.reset();
    resetButton.disabled = true;
    resetAlert.classList.add('hidden');
    resetModal.showModal();
    gsap.fromTo(resetModal, { y: 24, opacity: 0, scale: 0.97 }, { y: 0, opacity: 1, scale: 1, duration: 0.35, ease: 'power3.out' });
    resetForm.confirm.focus();
});

resetModal.querySelector('[data-close-modal]').addEventListener('click', closeReset);
resetModal.addEventListener('click', (event) => {
    if (event.target === resetModal) closeReset();
});

// The delete button only wakes up once DELETE is typed exactly
resetForm.confirm.addEventListener('input', () => {
    resetButton.disabled = resetForm.confirm.value.trim() !== 'DELETE';
});

resetForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (resetButton.disabled) return;

    resetButton.disabled = true;
    resetAlert.classList.add('hidden');

    try {
        const { data } = await window.axios.delete(resetForm.action, { data: { confirm: resetForm.confirm.value.trim() } });
        window.location.href = data.redirect_url;
    } catch (error) {
        const errors = error.response?.data?.errors;
        resetAlert.textContent = errors ? Object.values(errors)[0][0] : error.response?.data?.message ?? 'Something went wrong. Please try again.';
        resetAlert.classList.remove('hidden');
        resetButton.disabled = false;
    }
});
