import Chart from 'chart.js/auto';

// Charts on the Report page:
//   - dailyChart / weeklyChart : line charts (last 30 days, last 12 weeks)
//   - categoryChart            : horizontal bars, total per category, doubles as the legend
//   - monthlyChart             : stacked columns, one per month, split by category
//
// The element carrying x-data is replaced whenever the year changes (see wire:key in
// reports/index.blade.php), so every instance starts with fresh data and is destroyed afterwards.

const LINE = '#F3C400';
const INK = '#4D3900';
const GREY = '#D3D0C6'; // colour of the categories that are not hovered

const compact = new Intl.NumberFormat('en-PH', { notation: 'compact', maximumFractionDigits: 1 });

const peso = (n) =>
    '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

const pesoWhole = (n) => '₱' + Math.round(Number(n)).toLocaleString('en-PH');

const axisPeso = (value) => '₱' + compact.format(value);

function lineChart(canvas, series) {
    // One line per category. With no spending there are no category lines,
    // so fall back to one flat line for the total.
    const lines =
        series.categories && series.categories.length
            ? series.categories
            : [{ name: 'Spent', color: LINE, data: series.data }];

    const many = lines.length > 1;

    return new Chart(canvas, {
        type: 'line',
        data: {
            labels: series.labels,
            datasets: lines.map((line) => ({
                label: line.name,
                data: line.data,
                borderColor: line.color,
                backgroundColor: line.color,
                fill: false,
                tension: 0.35,
                borderWidth: 2.5,
                pointRadius: series.data.length > 20 ? 2 : 4,
                pointHoverRadius: 6,
                pointBackgroundColor: line.color,
            })),
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                // Click a legend item to hide / show that category's line.
                legend: {
                    display: many,
                    position: 'bottom',
                    labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, boxHeight: 8, padding: 14 },
                },
                tooltip: {
                    itemSort: (a, b) => b.parsed.y - a.parsed.y, // biggest first
                    filter: (item) => !many || item.parsed.y > 0, // skip categories with nothing that day
                    callbacks: {
                        title: (items) => series.titles[items[0].dataIndex],
                        label: (item) => (many ? ` ${item.dataset.label}: ${peso(item.parsed.y)}` : peso(item.parsed.y)),
                        footer: (items) =>
                            many && items.length
                                ? 'Total: ' + peso(items.reduce((sum, i) => sum + i.parsed.y, 0))
                                : '',
                    },
                },
            },
            scales: {
                x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 8 } },
                y: { beginAtZero: true, ticks: { callback: axisPeso } },
            },
        },
    });
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('recordsCharts', (data) => {
        // Chart.js objects are kept out of Alpine's reactive state on purpose (proxies break them).
        let charts = [];
        const hidden = new Set(); // ids of categories the user hid by clicking

        return {
            init() {
                // wait until the canvases (x-ref) exist
                this.$nextTick(() => this.draw());
            },

            destroy() {
                charts.forEach((chart) => chart.destroy());
                charts = [];
            },

            draw() {
                const refs = this.$refs;

                if (refs.dailyChart) charts.push(lineChart(refs.dailyChart, data.trends.daily));
                if (refs.weeklyChart) charts.push(lineChart(refs.weeklyChart, data.trends.weekly));

                if (refs.categoryChart && refs.monthlyChart) {
                    this.drawCategoryCharts(refs.categoryChart, refs.monthlyChart);
                }
            },

            drawCategoryCharts(categoryCanvas, monthlyCanvas) {
                const cats = data.breakdown.categories;

                let monthly = null;
                let category = null;
                let focus = null; // index of the category being hovered, or null

                // While one category is hovered, every other category turns grey.
                // A category hidden by a click is drawn faded (hex colour + 30% alpha).
                const colorOf = (cat, i) => {
                    if (focus !== null && focus !== i) return GREY;

                    return hidden.has(cat.id) ? cat.color + '4D' : cat.color;
                };

                // Same idea for the stacked chart (hidden categories are not drawn there at all)
                const segmentColor = (cat, i) => (focus !== null && focus !== i ? GREY : cat.color);

                const paint = () => {
                    if (!category || !monthly) return;

                    category.data.datasets[0].backgroundColor = cats.map(colorOf);
                    monthly.data.datasets.forEach((dataset, i) => {
                        dataset.backgroundColor = segmentColor(cats[i], i);
                    });

                    category.update('none');
                    monthly.update('none');
                };

                const setFocus = (index) => {
                    if (focus === index) return;

                    focus = index;
                    paint();
                };

                // Prints the amount at the end of each bar
                const valueLabels = {
                    id: 'valueLabels',
                    afterDatasetsDraw(chart) {
                        const { ctx } = chart;

                        ctx.save();
                        ctx.font = '600 12px Poppins, sans-serif';
                        ctx.textBaseline = 'middle';

                        chart.getDatasetMeta(0).data.forEach((bar, i) => {
                            const dimmed = hidden.has(cats[i].id) || (focus !== null && focus !== i);
                            ctx.fillStyle = dimmed ? INK + '66' : INK;
                            ctx.fillText(pesoWhole(cats[i].total), bar.x + 8, bar.y);
                        });

                        ctx.restore();
                    },
                };

                // Click a category on the left to hide / show it in the monthly chart.
                const toggle = (index) => {
                    const id = cats[index].id;

                    hidden.has(id) ? hidden.delete(id) : hidden.add(id);

                    monthly.setDatasetVisibility(index, !hidden.has(id));
                    paint();
                };

                // Left: total per category
                category = new Chart(categoryCanvas, {
                    type: 'bar',
                    data: {
                        labels: cats.map((c) => c.name),
                        datasets: [
                            {
                                data: cats.map((c) => c.total),
                                backgroundColor: cats.map(colorOf),
                                borderRadius: 8,
                                maxBarThickness: 30,
                            },
                        ],
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { right: 84 } }, // room for the amount labels
                        // hovering anywhere along a row counts, not only the bar itself
                        interaction: { mode: 'index', axis: 'y', intersect: false },
                        onClick: (_event, elements) => {
                            if (elements.length) toggle(elements[0].index);
                        },
                        onHover: (event, elements) => {
                            if (event.native) event.native.target.style.cursor = elements.length ? 'pointer' : 'default';
                            setFocus(elements.length ? elements[0].index : null);
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: { callbacks: { label: (item) => peso(item.parsed.x) } },
                        },
                        scales: {
                            x: { display: false, beginAtZero: true },
                            y: { grid: { display: false }, border: { display: false } },
                        },
                    },
                    plugins: [valueLabels],
                });

                // Right: one stacked column per month, one segment per category
                monthly = new Chart(monthlyCanvas, {
                    type: 'bar',
                    data: {
                        labels: data.breakdown.months,
                        datasets: cats.map((c) => ({
                            label: c.name,
                            data: c.months,
                            backgroundColor: c.color,
                            borderWidth: 0,
                            maxBarThickness: 48,
                        })),
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        // The tooltip lists the whole month, but the focus follows the exact segment under the cursor.
                        onHover: (event, _elements, chart) => {
                            if (!event.native) return;

                            const hit = chart.getElementsAtEventForMode(event.native, 'nearest', { intersect: true }, false);

                            setFocus(hit.length ? hit[0].datasetIndex : null);
                        },
                        plugins: {
                            legend: { display: false }, // the category chart is the legend
                            tooltip: {
                                itemSort: (a, b) => b.datasetIndex - a.datasetIndex, // top segment first
                                filter: (item) => item.parsed.y > 0,
                                callbacks: {
                                    label: (item) => ` ${item.dataset.label}: ${peso(item.parsed.y)}`,
                                    footer: (items) =>
                                        items.length ? 'Total: ' + peso(items.reduce((sum, i) => sum + i.parsed.y, 0)) : '',
                                },
                            },
                        },
                        scales: {
                            x: { stacked: true, grid: { display: false } },
                            y: { stacked: true, beginAtZero: true, ticks: { callback: axisPeso } },
                        },
                    },
                });

                // Back to full colour as soon as the mouse leaves a chart
                categoryCanvas.addEventListener('mouseleave', () => setFocus(null));
                monthlyCanvas.addEventListener('mouseleave', () => setFocus(null));

                charts.push(category, monthly);
            },
        };
    });
});