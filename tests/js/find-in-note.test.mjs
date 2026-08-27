import { test } from 'node:test';
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';

const dom = new JSDOM('<!doctype html><body></body>');
globalThis.document = dom.window.document;
globalThis.NodeFilter = dom.window.NodeFilter;

const { highlight, clearHighlights } = await import('../../resources/js/find-in-note.js');

const bodyWith = (html) => {
    const el = document.createElement('div');
    el.innerHTML = html;
    return el;
};

test('highlights every match, case-insensitively', () => {
    const el = bodyWith('<p>Queue and queue and QUEUE</p>');
    const hits = highlight(el, 'queue');

    assert.equal(hits.length, 3);
    assert.equal(el.querySelectorAll('mark.find-hit').length, 3);
    assert.equal(el.textContent, 'Queue and queue and QUEUE');
});

test('leaves the surrounding markup intact', () => {
    const el = bodyWith('<p>see <a href="/x">the queue docs</a> and <code>queue:work</code></p>');
    highlight(el, 'queue');

    assert.equal(el.querySelector('a').getAttribute('href'), '/x');
    assert.equal(el.querySelectorAll('code').length, 1);
    assert.equal(el.querySelectorAll('mark.find-hit').length, 2);
});

test('does not search the copy button or language label', () => {
    const el = bodyWith(`
        <div data-code-block data-has-label>
            <span class="code-lang-label">php</span>
            <pre><code>$copy = 'php';</code></pre>
            <button class="code-copy-btn">Copy</button>
        </div>`);

    assert.equal(highlight(el, 'copy').length, 1, 'only the code text should match');
    assert.equal(highlight(el, 'php').length, 1, 'the language label must not match');
});

test('clearing restores the original text exactly', () => {
    const original = '<p>Queue and queue</p>';
    const el = bodyWith(original);

    highlight(el, 'queue');
    clearHighlights(el);

    assert.equal(el.innerHTML, original);
});

test('clearing keeps DOM injected after load, such as copy buttons', () => {
    const el = bodyWith('<div data-code-block><pre><code>queue</code></pre></div>');
    const button = document.createElement('button');
    button.className = 'code-copy-btn';
    button.textContent = 'Copy';
    el.querySelector('[data-code-block]').append(button);

    highlight(el, 'queue');
    clearHighlights(el);

    assert.equal(el.querySelectorAll('.code-copy-btn').length, 1);
});

test('searching repeatedly does not nest highlights', () => {
    const el = bodyWith('<p>queue queue</p>');

    highlight(el, 'queue');
    highlight(el, 'queue');
    highlight(el, 'que');

    assert.equal(el.querySelectorAll('mark mark').length, 0);
    assert.equal(el.textContent, 'queue queue');
});

test('treats regex metacharacters as literal text', () => {
    const el = bodyWith('<p>cost is $5.00 (approx) [see notes] a+b</p>');

    for (const [query, expected] of [['$5.00', 1], ['(approx)', 1], ['[see notes]', 1], ['a+b', 1], ['.*', 0]]) {
        assert.equal(highlight(el, query).length, expected, `query: ${query}`);
    }
});

test('an empty query clears rather than matching everything', () => {
    const el = bodyWith('<p>queue</p>');

    highlight(el, 'queue');
    assert.equal(highlight(el, '').length, 0);
    assert.equal(el.innerHTML, '<p>queue</p>');
});

test('matches spanning a previous highlight boundary are found', () => {
    const el = bodyWith('<p>retry_after</p>');

    highlight(el, 'retry');
    // "retry_after" was split into a mark plus a text node; normalize() must rejoin it.
    assert.equal(highlight(el, 'retry_after').length, 1);
});
