import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { setImmediate } from 'node:timers/promises';
import test from 'node:test';
import { runInNewContext } from 'node:vm';

test('a search response cannot replace a status tab selected while its body is loading', async () => {
    const source = readFileSync(new URL('../../public/admin-products.js', import.meta.url), 'utf8');
    const handlers = {};
    const location = new URL('https://shop.test/admin/products');
    const hiddenTab = { dataset: { filterTab: 'hidden' }, href: location.href + '?status=hidden' };
    const panel = {
        dataset: { canFilterLocally: 'true' },
        classList: new Set(),
        addEventListener: (type, handler) => { handlers[type] = handler; },
        contains: () => true,
        querySelector: () => null,
        querySelectorAll: () => [],
        setAttribute() {},
        removeAttribute() {},
    };
    panel.classList.remove = panel.classList.delete;
    let finishResponse;
    const responseBody = new Promise((resolve) => { finishResponse = resolve; });
    let searchSignal;
    const history = [];

    runInNewContext(source, {
        AbortController,
        URL,
        FormData: class { get() { return 'active'; } },
        document: { querySelector: () => panel },
        window: {
            addEventListener() {},
            location,
            history: { pushState: (_state, _title, url) => { history.push(url); } },
        },
        fetch: async (_url, { signal }) => {
            searchSignal = signal;
            return { ok: true, text: () => responseBody };
        },
    });

    const searchForm = { action: location.href };
    handlers.submit({ target: { closest: () => searchForm }, preventDefault() {} });
    await setImmediate();
    handlers.click({ button: 0, target: { closest: () => hiddenTab }, preventDefault() {} });
    finishResponse('<section data-products-panel></section>');
    await setImmediate();

    assert.equal(searchSignal.aborted, true);
    assert.equal(panel.dataset.currentFilter, 'hidden');
    assert.deepEqual(history, [hiddenTab.href]);
    assert.equal(location.search, '');
    assert.equal(panel.classList.has('is-loading'), false);
});

test('switching tabs locally when there are zero products keeps the unified empty heading', () => {
    const source = readFileSync(new URL('../../public/admin-products.js', import.meta.url), 'utf8');
    const handlers = {};
    const location = new URL('https://shop.test/admin/products');
    const activeTab = { dataset: { filterTab: 'active' }, href: location.href + '?status=active' };
    const heading = { textContent: 'Chưa có sản phẩm nào' };
    const serverEmpty = { querySelector: (selector) => (selector === '[data-empty-heading]' ? heading : null) };
    const panel = {
        dataset: { canFilterLocally: 'true', totalCount: '0' },
        classList: new Set(),
        addEventListener: (type, handler) => { handlers[type] = handler; },
        contains: () => true,
        querySelector: (selector) => (selector === '[data-server-empty]' ? serverEmpty : null),
        querySelectorAll: () => [],
        setAttribute() {},
        removeAttribute() {},
    };

    runInNewContext(source, {
        AbortController,
        URL,
        FormData: class { get() { return 'all'; } },
        document: { querySelector: () => panel },
        window: {
            addEventListener() {},
            location,
            history: { pushState() {} },
        },
    });

    handlers.click({ button: 0, target: { closest: () => activeTab }, preventDefault() {} });

    assert.equal(heading.textContent, 'Chưa có sản phẩm nào');
    assert.equal(panel.dataset.currentFilter, 'active');
});
