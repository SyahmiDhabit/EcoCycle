const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');
const postcss = require('postcss');
const root = path.resolve(__dirname, '..');

function runtime({ empty = false, offline = false, type = 'line', width = 280 } = {}) {
    const events = {};
    const details = { open: true };
    const input = {};
    const label = { hidden: false, querySelector: () => input };
    const period = { value: 'month', addEventListener: (_, callback) => { events.change = callback; } };
    const canvas = { dataset: { chartType: type, series: JSON.stringify(type === 'line' ? { Sales: { Nov: empty ? 0 : 12.3 }, Purchases: { Nov: 0 } } : { Paper: empty ? 0 : 3 }), currency: type === 'line' ? 'MYR' : '', metric: 'Records' },
        parentElement: { clientWidth: width, classList: { add() {}, remove() {} } }, closest: () => ({ querySelector: () => details }) };
    const charts = [];
    let observer;
    let dark = false;
    class ChartDouble {
        constructor(canvas, config) { this.canvas = canvas; this.options = config.options; this.data = config.data; this.sizes = []; charts.push(this); }
        update() {}
        resize(...size) { this.sizes.push(size); }
    }
    const context = {
        document: { documentElement: {}, getElementById: () => period,
            querySelectorAll: selector => selector === '[data-custom-date]' ? [label] : selector === '.report-chart-data' ? [details] : [canvas] },
        window: { Chart: offline ? undefined : ChartDouble, addEventListener: (name, callback) => { events[name] = callback; }, matchMedia: () => ({ addEventListener: (_, callback) => { events.printMedia = callback; } }) },
        Chart: ChartDouble, MutationObserver: class { constructor(callback) { observer = callback; } observe() {} },
        getComputedStyle: () => ({ getPropertyValue: name => name === '--report-chart-text' ? (dark ? '#acbcb0' : '#4e6254') : '' }),
    };
    vm.runInNewContext(fs.readFileSync(path.join(root, 'public/js/business/reports.js'), 'utf8'), context);
    return { charts, details, events, period, input, label, dark: () => { dark = true; observer(); } };
}

test('payment chart retains separate sales/purchases and currency tooltip', () => {
    const page = runtime();
    assert.equal(page.charts.length, 1);
    assert.equal(page.charts[0].data.datasets.length, 2);
    assert.match(page.charts[0].options.plugins.tooltip.callbacks.label({ dataset: { label: 'Sales' }, parsed: { y: 12.3 } }), /12\.30/);
    assert.equal(page.charts[0].options.color, '#4e6254');
    page.dark();
    assert.equal(page.charts[0].options.color, '#acbcb0');
});

test('empty or unavailable charts retain accessible data without fabricated plots', () => {
    assert.equal(runtime({ empty: true }).charts.length, 0);
    const offline = runtime({ offline: true });
    assert.equal(offline.charts.length, 0);
    assert.equal(offline.details.open, true);
});

test('custom dates enable validation and print restores expanded chart data', () => {
    const page = runtime();
    assert.equal(page.input.disabled, true);
    page.period.value = 'custom';
    page.events.change();
    assert.equal(page.input.required, true);
    assert.equal(page.label.hidden, false);
    assert.equal(page.details.open, false);
    page.events.beforeprint();
    assert.equal(page.details.open, true);
    page.events.afterprint();
    assert.equal(page.details.open, false);
});

test('horizontal bar tooltips use quantities rather than category indices', () => {
    const page = runtime({ type: 'bar' });
    assert.equal(page.charts[0].options.plugins.tooltip.callbacks.label({ dataset: { label: 'Records' }, parsed: { x: 3, y: 0 } }), 'Records: 3');
    assert.equal(page.charts[0].options.scales.y.ticks.callback, undefined);
});

test('printing fits each chart to its own card and preserves the original values', () => {
    for (const width of [280, 620]) {
        const page = runtime({ width });
        const data = JSON.stringify(page.charts[0].data);
        page.events.beforeprint();
        assert.deepEqual(page.charts[0].sizes.at(-1), [width, 160]);
        page.events.printMedia({ matches: true });
        assert.deepEqual(page.charts[0].sizes.at(-1), [width, 160]);
        page.events.afterprint();
        assert.deepEqual(page.charts[0].sizes.at(-1), []);
        assert.equal(JSON.stringify(page.charts[0].data), data);
    }
});

test('business native dark mode and print changes are scoped to the reports page', () => {
    const css = postcss.parse(fs.readFileSync(path.join(root, 'public/css/business/reports.css'), 'utf8'));
    css.walkRules(rule => {
        assert.match(rule.selector, /reports-workspace|business-reports/);
    });
});
