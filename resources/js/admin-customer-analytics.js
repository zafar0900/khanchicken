import { createAnalyticsChart, createLoader, fillTable } from './admin/analytics-chart';
import { money, weight } from './admin/format';

const chartElement = document.querySelector('[data-chart]');
const rangeSelect = document.querySelector('[data-range]');
const tableBody = document.querySelector('[data-table-body]');

const chart = createAnalyticsChart(chartElement, {
    series: [
        { key: 'supply', label: 'Supply amount', color: 'var(--color-navy-500)' },
        { key: 'paid', label: 'Paid', color: 'var(--color-ember-500)' },
    ],
    details: [{ label: 'Supply weight', value: (bucket) => weight(bucket.weight) }],
});

function render(analytics) {
    document.querySelector('[data-period]').textContent = analytics.period;
    document.querySelector('[data-stat="weight"]').textContent = weight(analytics.totals.weight);
    document.querySelector('[data-stat="supply"]').textContent = money(analytics.totals.supply);
    document.querySelector('[data-stat="paid"]').textContent = money(analytics.totals.paid);
    document.querySelector('[data-stat="remaining"]').textContent = money(analytics.remaining);

    fillTable(tableBody, analytics.buckets, [
        (bucket) => weight(bucket.weight),
        (bucket) => money(bucket.supply),
        (bucket) => money(bucket.paid),
    ]);
    chart.render(analytics);
}

const load = createLoader(chartElement, render);

rangeSelect.addEventListener('change', () => {
    const url = `${rangeSelect.dataset.url}?range=${rangeSelect.value}`;
    load(url).catch(() => { window.location.href = url; });
});

render(JSON.parse(document.querySelector('[data-analytics]').textContent));
