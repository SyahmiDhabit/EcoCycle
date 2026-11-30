const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');
const postcss = require('postcss');

const rootPath = path.resolve(__dirname, '..');
const read = (file) => fs.readFileSync(path.join(rootPath, file), 'utf8');
const styles = postcss.parse(read('public/css/admin/review.css'));
const palette = (mode) => {
    const values = {};
    styles.walkRules((rule) => {
        if (rule.selector === ':root' || rule.selector === ':root[data-theme-scope="admin"]'
            || (mode === 'dark' && rule.selector === ':root[data-theme-scope="admin"][data-theme="dark"]')) {
            rule.walkDecls((declaration) => { values[declaration.prop] = declaration.value; });
        }
    });
    return values;
};

function reportRuntime({ mode = 'light', offline = false, empty = false, chartData } = {}) {
    const root = { dataset: { theme: mode } };
    const listeners = {};
    const element = (value = '') => ({ value, addEventListener(type, callback) { this[type] = callback; } });
    const elements = {
        'report-period': element('month'),
        'report-from': element('2026-11-01'),
        'report-to': element('2026-11-29'),
        'report-print': element(),
        'admin-report-data': { textContent: JSON.stringify(chartData || {
            trend: { labels: ['29 Nov'], orders: [empty ? 0 : 2], paid: [empty ? 0 : 1] },
            statuses: empty ? {} : { Completed: 2 }, categories: empty ? {} : { Paper: 1 }, waste: empty ? {} : { Recycled: 1 },
        }) },
    };
    const fallbacks = {};
    for (const key of ['trend', 'statuses', 'categories', 'waste']) {
        elements[`report-chart-${key}`] = { id: `report-chart-${key}`, parentElement: { hidden: true } };
        fallbacks[key] = { hidden: false };
    }
    const charts = [];
    let observer;
    let observedOptions;
    let printed = false;
    class ChartDouble {
        static defaults = { color: 'unchanged shared defaults' };
        constructor(canvas, config) {
            this.canvas = canvas;
            this.config = config;
            this.data = config.data;
            this.options = config.options;
            this.updates = [];
            charts.push(this);
        }
        update(mode) { this.updates.push(mode); }
    }
    const context = {
        document: {
            documentElement: root,
            getElementById: (id) => elements[id],
            querySelector: (selector) => fallbacks[selector.match(/data-fallback="([^"]+)"/)[1]],
        },
        getComputedStyle: () => ({ getPropertyValue: (name) => palette(root.dataset.theme)[name] || '' }),
        MutationObserver: class {
            constructor(callback) { observer = callback; }
            observe(target, options) { assert.equal(target, root); observedOptions = options; }
        },
        window: { print: () => { printed = true; }, addEventListener: (event, callback) => { listeners[event] = callback; } },
        console,
        ...(offline ? {} : { Chart: ChartDouble }),
    };
    vm.runInNewContext(read('public/js/admin/reports.js'), context);
    return { root, elements, charts, fallbacks, listeners, observedOptions,
        toggle(mode) { root.dataset.theme = mode; observer(); },
        printed: () => printed, sharedDefaults: ChartDouble.defaults };
}

test('saved dark mode styles all chart types on initial load', () => {
    const runtime = reportRuntime({ mode: 'dark' });
    assert.equal(runtime.charts.length, 4);
    for (const chart of runtime.charts) {
        assert.equal(chart.options.plugins.legend.labels.color, '#acbcb0');
        assert.equal(chart.options.plugins.tooltip.bodyColor, '#18261e');
        assert.equal(chart.updates[0], 'none');
    }
    assert.equal(runtime.charts[0].data.datasets[0].borderColor, '#85d7a3');
    assert.equal(runtime.charts[0].options.scales.y.grid.color, '#3a5142');
    assert.equal(runtime.charts[1].data.datasets[0].borderColor, '#18261e');
});

test('switching light to dark and back restores chart colours without changing report values', () => {
    const runtime = reportRuntime();
    const values = runtime.charts.map((chart) => JSON.stringify(chart.data.datasets.map((series) => series.data)));
    const instances = runtime.charts.slice();
    assert.equal(runtime.charts[0].data.datasets[0].borderColor, '#176b40');
    runtime.toggle('dark');
    assert.equal(runtime.charts[0].data.datasets[1].borderColor, '#8fcbd7');
    assert.equal(runtime.charts[2].data.datasets[0].backgroundColor[0], '#85d7a3');
    runtime.toggle('light');
    assert.equal(runtime.charts[0].data.datasets[1].borderColor, '#548894');
    assert.equal(runtime.charts[0].options.plugins.legend.labels.color, '#666');
    assert.equal(runtime.charts[0].options.scales.y.grid.color, 'rgba(0, 0, 0, .1)');
    runtime.charts.forEach((chart, index) => {
        assert.equal(chart, instances[index]);
        assert.equal(JSON.stringify(chart.data.datasets.map((series) => series.data)), values[index]);
    });
    assert.equal(runtime.observedOptions.attributeFilter[0], 'data-theme');
    assert.equal(runtime.sharedDefaults.color, 'unchanged shared defaults');
});

test('charts recover their dark colours after printing', () => {
    const runtime = reportRuntime();
    runtime.root.dataset.theme = 'dark';
    runtime.listeners.afterprint();
    assert.equal(runtime.charts[0].options.plugins.tooltip.titleColor, '#18261e');
    assert.equal(runtime.charts[0].data.datasets[0].borderColor, '#85d7a3');
});

test('offline chart loading keeps tables, date filters and printing functional', () => {
    const runtime = reportRuntime({ offline: true });
    assert.equal(runtime.charts.length, 0);
    assert.equal(runtime.elements['report-from'].disabled, true);
    runtime.elements['report-period'].value = 'custom';
    runtime.elements['report-period'].change();
    assert.equal(runtime.elements['report-from'].disabled, false);
    runtime.elements['report-from'].value = '2026-11-20';
    runtime.elements['report-from'].change();
    assert.equal(runtime.elements['report-to'].min, '2026-11-20');
    runtime.elements['report-print'].click();
    assert.equal(runtime.printed(), true);
    Object.values(runtime.fallbacks).forEach((fallback) => assert.equal(fallback.hidden, false));
});

test('empty statistics stay empty and visible without inventing chart values', () => {
    const runtime = reportRuntime({ empty: true });
    assert.equal(runtime.charts.length, 0);
    Object.values(runtime.fallbacks).forEach((fallback) => assert.equal(fallback.hidden, false));
});

for (const [interval, labels] of [['daily', ['27 Nov', '28 Nov', '29 Nov']], ['monthly', ['Jan 2026', 'Feb 2026', 'Mar 2026']]]) {
    test(`${interval} activity preserves separate series and distinguishes orders from payments`, () => {
        const runtime = reportRuntime({ chartData: {
            trend: { labels, orders: [0, 2, 0], paid: [1, 0, 0] }, statuses: {}, categories: {}, waste: {},
        } });
        assert.equal(runtime.charts.length, 1);
        const chart = runtime.charts[0];
        assert.equal(chart.config.type, 'line');
        assert.equal(JSON.stringify(chart.data.labels), JSON.stringify(labels));
        assert.equal(JSON.stringify(chart.data.datasets[0].data), '[0,2,0]');
        assert.equal(JSON.stringify(chart.data.datasets[1].data), '[1,0,0]');
        assert.notEqual(chart.data.datasets[0].pointStyle, chart.data.datasets[1].pointStyle);
        assert.equal(chart.data.datasets[0].tension, 0);
        assert.equal(chart.options.interaction.intersect, false);
        assert.equal(runtime.fallbacks.trend.hidden, true);
        runtime.toggle('dark');
        assert.equal(chart.options.scales.y.title.color, '#acbcb0');
        runtime.toggle('light');
        assert.equal(chart.options.scales.y.title.color, '#666');
        assert.equal(JSON.stringify(chart.data.datasets[0].data), '[0,2,0]');
    });
}

test('payment-only activity still renders the transaction chart', () => {
    const runtime = reportRuntime({ chartData: {
        trend: { labels: ['29 Nov'], orders: [0], paid: [1] }, statuses: {}, categories: {}, waste: {},
    } });
    assert.equal(runtime.charts.length, 1);
    assert.equal(runtime.charts[0].canvas.id, 'report-chart-trend');
    assert.equal(runtime.fallbacks.trend.hidden, true);
});

test('empty transaction activity does not hide unrelated material or waste activity', () => {
    const runtime = reportRuntime({ chartData: {
        trend: { labels: ['29 Nov'], orders: [0], paid: [0] }, statuses: {}, categories: { Paper: 1 }, waste: { Recycled: 1 },
    } });
    assert.equal(runtime.elements['report-chart-trend'].parentElement.hidden, true);
    assert.equal(runtime.fallbacks.trend.hidden, false);
    assert.equal(runtime.elements['report-chart-statuses'].parentElement.hidden, true);
    assert.equal(runtime.fallbacks.categories.hidden, true);
    assert.equal(runtime.fallbacks.waste.hidden, true);
    assert.equal(runtime.charts.length, 2);
});

test('dark palette has readable text and action colours on native Admin surfaces', () => {
    const values = palette('dark');
    function luminance(hex) {
        const channels = hex.slice(1).match(/../g).map((channel) => parseInt(channel, 16) / 255)
            .map((channel) => channel <= .04045 ? channel / 12.92 : ((channel + .055) / 1.055) ** 2.4);
        return channels[0] * .2126 + channels[1] * .7152 + channels[2] * .0722;
    }
    function contrast(text, surface) {
        const light = Math.max(luminance(text), luminance(surface));
        const dark = Math.min(luminance(text), luminance(surface));
        assert.ok((light + .05) / (dark + .05) >= 4.5, `${text} on ${surface}`);
    }
    for (const surface of [values['--paper'], values['--white'], values['--surface-subtle']]) {
        contrast(values['--ink'], surface);
        contrast(values['--muted'], surface);
        contrast(values['--green'], surface);
    }
    contrast('#10271a', '#8ed5a5');
    contrast(values['--amber'], values['--amber-bg']);
    contrast(values['--red'], values['--red-bg']);
    contrast(values['--admin-chart-text'], values['--white']);
    contrast(values['--admin-chart-tooltip-ink'], values['--admin-chart-tooltip-bg']);
});
