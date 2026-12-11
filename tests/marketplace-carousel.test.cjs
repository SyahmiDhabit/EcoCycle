const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

test('marketplace photos advance every three seconds without controls and can be swiped', () => {
    const photos = [{ hidden: false }, { hidden: true }];
    const carouselListeners = {};
    const documentListeners = {};
    let intervalCallback = null;
    let intervalDelay = null;

    const carousel = {
        querySelectorAll: () => photos,
        querySelector: () => null,
        hasAttribute: (name) => name === 'data-market-carousel',
        addEventListener(name, callback) { carouselListeners[name] = callback; },
    };

    const context = {
        document: {
            hidden: false,
            querySelectorAll: () => [carousel],
            addEventListener(name, callback) { documentListeners[name] = callback; },
        },
        window: {
            matchMedia: (query) => ({ matches: query === '(hover: hover)' }),
            setInterval(callback, delay) {
                intervalCallback = callback;
                intervalDelay = delay;
                return 1;
            },
            clearInterval() { intervalCallback = null; },
        },
    };

    const script = fs.readFileSync(path.join(__dirname, '../public/js/hero-carousel.js'), 'utf8');
    vm.runInNewContext(script, context);

    assert.equal(intervalDelay, 3000);
    intervalCallback();
    assert.equal(photos[0].hidden, true);
    assert.equal(photos[1].hidden, false);

    carouselListeners.mouseenter();
    assert.equal(intervalCallback, null);

    carouselListeners.pointerdown({ clientX: 100 });
    carouselListeners.pointerup({ clientX: 20 });
    assert.equal(photos[0].hidden, false);
    assert.equal(photos[1].hidden, true);

    carouselListeners.mouseleave();
    assert.equal(intervalDelay, 3000);
    assert.equal(typeof intervalCallback, 'function');

    carouselListeners.keydown({ key: ' ', preventDefault() {} });
    assert.equal(intervalCallback, null);
    assert.equal(typeof documentListeners.visibilitychange, 'function');
});
