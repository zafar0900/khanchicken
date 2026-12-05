import { money, shortMoney } from './format';

const SVG = 'http://www.w3.org/2000/svg';
const HEIGHT = 300;
const MARGIN = { top: 12, right: 8, bottom: 30, left: 64 };

function svg(name, attrs = {}) {
    const node = document.createElementNS(SVG, name);
    Object.entries(attrs).forEach(([key, value]) => node.setAttribute(key, value));
    return node;
}

// Round the top up to a clean number so the gridlines land on readable values
function niceMax(value) {
    if (value <= 0) return 1000;
    const magnitude = 10 ** Math.floor(Math.log10(value));
    const step = [1, 2, 2.5, 5, 10].find((m) => m * magnitude >= value / 4) * magnitude;

    return Math.ceil(value / step) * step;
}

// Bar with only its top corners rounded, sitting flat on the baseline
function barPath(x, y, width, height) {
    const r = Math.min(4, width / 2, height);

    return `M${x},${y + height}V${y + r}Q${x},${y} ${x + r},${y}H${x + width - r}Q${x + width},${y} ${x + width},${y + r}V${y + height}Z`;
}

// Grouped money bars, one group per bucket. `details` are extra tooltip rows like weight
export function createAnalyticsChart(chart, { series, details = [] }) {
    const tooltip = chart.querySelector('[data-tooltip]');
    let analytics = null;

    function showTooltip(bucket, centerX) {
        tooltip.replaceChildren();

        const title = document.createElement('p');
        title.className = 'font-semibold';
        title.textContent = bucket.title;
        tooltip.append(title);

        const rows = [
            ...details.map((detail) => [detail.label, detail.value(bucket), null]),
            ...series.map((item) => [item.label, money(bucket[item.key]), item.color]),
        ];

        rows.forEach(([label, value, color]) => {
            const row = document.createElement('p');
            row.className = 'mt-1 flex items-center justify-between gap-4 text-navy-100';

            const name = document.createElement('span');
            name.className = 'flex items-center gap-2';
            if (color) {
                const swatch = document.createElement('span');
                swatch.className = 'h-2.5 w-2.5 rounded-sm';
                swatch.style.background = color;
                name.append(swatch);
            }
            name.append(label);

            const amount = document.createElement('span');
            amount.className = 'font-semibold text-white';
            amount.textContent = value;

            row.append(name, amount);
            tooltip.append(row);
        });

        tooltip.classList.remove('hidden');
        const left = Math.min(Math.max(centerX - tooltip.offsetWidth / 2, 0), chart.clientWidth - tooltip.offsetWidth);
        tooltip.style.left = `${left}px`;
        tooltip.style.top = `${MARGIN.top}px`;
    }

    function draw() {
        if (!analytics) return;

        chart.querySelector('svg')?.remove();
        chart.querySelector('[data-empty]')?.remove();
        tooltip.classList.add('hidden');

        const buckets = analytics.buckets;
        const width = chart.clientWidth;
        const plotWidth = width - MARGIN.left - MARGIN.right;
        const plotHeight = HEIGHT - MARGIN.top - MARGIN.bottom;
        const max = niceMax(Math.max(...buckets.flatMap((bucket) => series.map((item) => bucket[item.key]))));
        const y = (value) => MARGIN.top + plotHeight - (value / max) * plotHeight;

        const root = svg('svg', { width, height: HEIGHT, viewBox: `0 0 ${width} ${HEIGHT}`, role: 'img', 'aria-label': `${series.map((item) => item.label).join(', ')}, ${analytics.period}` });

        for (let i = 0; i <= 4; i++) {
            const value = (max / 4) * i;
            root.append(svg('line', { x1: MARGIN.left, x2: width - MARGIN.right, y1: y(value), y2: y(value), stroke: i === 0 ? 'var(--color-navy-300)' : 'var(--color-navy-100)', 'stroke-width': 1 }));

            const label = svg('text', { x: MARGIN.left - 10, y: y(value) + 4, 'text-anchor': 'end', 'font-size': 11, fill: 'var(--color-navy-500)' });
            label.textContent = shortMoney(value);
            root.append(label);
        }

        const band = plotWidth / buckets.length;
        const group = Math.min(band * 0.75, 22 * series.length);
        const barWidth = (group - (series.length - 1) * 2) / series.length;
        const labelEvery = buckets.length > 12 ? Math.ceil(buckets.length / 8) : 1;

        const highlight = svg('rect', { y: MARGIN.top, width: band, height: plotHeight, fill: 'var(--color-navy-50)', visibility: 'hidden' });
        root.append(highlight);

        buckets.forEach((bucket, index) => {
            const bandX = MARGIN.left + band * index;
            const groupX = bandX + (band - group) / 2;

            series.forEach((item, position) => {
                const value = bucket[item.key];
                if (value <= 0) return;

                const top = y(value);
                root.append(svg('path', { d: barPath(groupX + position * (barWidth + 2), top, barWidth, MARGIN.top + plotHeight - top), fill: item.color }));
            });

            if (index % labelEvery === 0) {
                const label = svg('text', { x: bandX + band / 2, y: HEIGHT - 10, 'text-anchor': 'middle', 'font-size': 11, fill: 'var(--color-navy-500)' });
                label.textContent = bucket.label;
                root.append(label);
            }

            // The whole column answers to hover, not just the thin bars
            const hit = svg('rect', { x: bandX, y: MARGIN.top, width: band, height: plotHeight, fill: 'transparent' });
            hit.addEventListener('mouseenter', () => {
                highlight.setAttribute('x', bandX);
                highlight.setAttribute('visibility', 'visible');
                showTooltip(bucket, bandX + band / 2);
            });
            hit.addEventListener('mouseleave', () => {
                highlight.setAttribute('visibility', 'hidden');
                tooltip.classList.add('hidden');
            });
            root.append(hit);
        });

        chart.append(root);

        if (series.every((item) => analytics.totals[item.key] === 0)) {
            const empty = document.createElement('p');
            empty.dataset.empty = '';
            empty.className = 'pointer-events-none absolute inset-0 flex items-center justify-center pb-8 text-sm font-medium text-navy-700/60';
            empty.textContent = 'Nothing recorded in this period.';
            chart.append(empty);
        }
    }

    new ResizeObserver(draw).observe(chart);

    return {
        render(data) {
            analytics = data;
            draw();
        },
    };
}

// Fills a <tbody> with one row per bucket, first cell left aligned
export function fillTable(body, buckets, columns) {
    body.replaceChildren(...buckets.map((bucket) => {
        const row = document.createElement('tr');
        [bucket.title, ...columns.map((column) => column(bucket))].forEach((value, index) => {
            const cell = document.createElement('td');
            cell.className = index === 0 ? 'px-4 py-2.5 text-navy-800' : 'px-4 py-2.5 text-right text-navy-800';
            cell.textContent = value;
            row.append(cell);
        });
        return row;
    }));
}

// Fetches new numbers as JSON, dropping any answer that arrives after a newer request
export function createLoader(chart, onLoad) {
    let pending = null;

    return async (url) => {
        pending?.abort();
        const controller = new AbortController();
        pending = controller;
        chart.classList.add('opacity-50');

        try {
            const response = await fetch(url, { signal: controller.signal, headers: { Accept: 'application/json' } });
            const data = await response.json();
            if (!response.ok) throw Object.assign(new Error(data.message), { data });

            onLoad(data);
            history.replaceState(null, '', url);
            return data;
        } catch (error) {
            if (error.name === 'AbortError') return null;
            throw error;
        } finally {
            if (pending === controller) chart.classList.remove('opacity-50');
        }
    };
}
