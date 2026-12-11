const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

test('state map loads and places pins only where approved companies exist', async () => {
    const status = { hidden: false, textContent: 'Loading map…' };
    const section = { dataset: { mapState: 'Selangor', companyCount: '1' }, hidden: true };
    const emptySection = { dataset: { mapState: 'Johor', companyCount: '0' }, hidden: true };
    const detail = { hidden: true, querySelectorAll: () => [section, emptySection] };
    const close = { addEventListener() {} };
    const canvas = {};
    let fitCount = 0;
    let pinCount = 0;
    let clickState;

    const layer = {
        feature: { properties: { state: 'Selangor' } },
        bindTooltip() {},
        on(event, callback) {
            if (event === 'click' && this.feature.properties.state === 'Selangor') {
                clickState = callback;
            }
        },
        getElement: () => null,
        getBounds: () => ({ getCenter: () => [3.4, 101.4] }),
        setStyle() {},
        bringToFront() {},
    };
    const emptyLayer = {
        ...layer,
        feature: { properties: { state: 'Johor' } },
    };

    const boundariesLayer = {
        addTo() { return this; },
        eachLayer(callback) { [layer, emptyLayer].forEach(callback); },
        getBounds() { return {}; },
        resetStyle() {},
    };

    const leaflet = {
        map: () => ({
            invalidateSize() {},
            fitBounds() { fitCount++; },
        }),
        geoJSON(boundaries, options) {
            options.onEachFeature(layer.feature, layer);
            options.onEachFeature(emptyLayer.feature, emptyLayer);
            return boundariesLayer;
        },
        divIcon: () => ({}),
        marker: () => {
            pinCount++;
            return { addTo() { return this; }, on() { return this; } };
        },
    };

    const mapContainer = {
        querySelector(selector) {
            return {
                '[data-map-status]': status,
                '[data-map-detail]': detail,
                '[data-map-close]': close,
                '.hero-map-canvas': canvas,
            }[selector];
        },
    };

    class ResizeObserverDouble {
        observe() {}
    }

    const context = {
        document: { querySelector: () => mapContainer },
        window: { L: leaflet, ResizeObserver: ResizeObserverDouble, matchMedia: () => ({ matches: false }) },
        L: leaflet,
        ResizeObserver: ResizeObserverDouble,
        fetch: async () => ({ ok: true, json: async () => ({ features: [layer.feature] }) }),
        console,
    };

    const script = fs.readFileSync(path.join(__dirname, '../public/js/company-map.js'), 'utf8');
    vm.runInNewContext(script, context);
    await new Promise((resolve) => setImmediate(resolve));

    assert.equal(status.hidden, true);
    assert.equal(fitCount, 1);
    assert.equal(pinCount, 1);

    clickState();
    assert.equal(detail.hidden, false);
    assert.equal(section.hidden, false);
});
