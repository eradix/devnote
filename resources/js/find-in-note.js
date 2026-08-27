/**
 * Find within a single note.
 *
 * The browser's own Ctrl+F searches the whole page -- sidebar, tag names, button
 * labels -- and gives no sense of where you are in the note. This is scoped to the
 * rendered note body, counts matches, and steps through them.
 */

const DEBOUNCE_MS = 150;

/** Text inside these should never be searched or highlighted. */
const IGNORED = '.code-copy-btn, .code-lang-label, script, style';

const escapeRegex = (value) => value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

/**
 * Unwraps previous highlights.
 *
 * Deliberately surgical rather than restoring a snapshot of innerHTML: the copy
 * buttons and language labels are injected into this same subtree after load, and
 * resetting innerHTML would silently delete them.
 */
export const clearHighlights = (root) => {
    root.querySelectorAll('mark.find-hit').forEach((hit) => {
        hit.replaceWith(document.createTextNode(hit.textContent));
    });

    // Rejoin the text nodes left behind, so the next search can match across what was
    // previously a highlight boundary.
    root.normalize();
};

const textNodesIn = (root) => {
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
        acceptNode(node) {
            if (!node.nodeValue.trim()) return NodeFilter.FILTER_REJECT;
            if (node.parentElement?.closest(IGNORED)) return NodeFilter.FILTER_REJECT;
            return NodeFilter.FILTER_ACCEPT;
        },
    });

    const nodes = [];
    let current;
    while ((current = walker.nextNode())) nodes.push(current);
    return nodes;
};

export const highlight = (root, query) => {
    clearHighlights(root);
    if (query === '') return [];

    const pattern = new RegExp(escapeRegex(query), 'gi');

    // Collected up front: wrapping matches mutates the tree as we go.
    for (const node of textNodesIn(root)) {
        const text = node.nodeValue;
        pattern.lastIndex = 0;
        if (!pattern.test(text)) continue;

        pattern.lastIndex = 0;
        const fragment = document.createDocumentFragment();
        let cursor = 0;
        let match;

        while ((match = pattern.exec(text)) !== null) {
            if (match.index > cursor) {
                fragment.append(text.slice(cursor, match.index));
            }

            const mark = document.createElement('mark');
            mark.className = 'find-hit';
            mark.textContent = match[0];
            fragment.append(mark);

            cursor = match.index + match[0].length;

            // A zero-length match would loop forever.
            if (match[0].length === 0) pattern.lastIndex++;
        }

        if (cursor < text.length) fragment.append(text.slice(cursor));
        node.replaceWith(fragment);
    }

    return [...root.querySelectorAll('mark.find-hit')];
};

export const initFindInNote = () => {
    const bar = document.querySelector('[data-find-bar]');
    const body = document.querySelector('[data-note-body]');
    if (!bar || !body) return;

    const input = bar.querySelector('[data-find-input]');
    const count = bar.querySelector('[data-find-count]');
    const openers = document.querySelectorAll('[data-find-open]');

    let hits = [];
    let index = 0;
    let timer = null;

    const paint = () => {
        hits.forEach((hit, i) => hit.classList.toggle('is-current', i === index));

        if (input.value === '') {
            count.textContent = '';
        } else if (hits.length === 0) {
            count.textContent = 'no matches';
        } else {
            count.textContent = `${index + 1} of ${hits.length}`;
        }
    };

    const goTo = (position) => {
        if (hits.length === 0) return;

        // Wraps in both directions, so Enter past the last match returns to the first.
        index = (position + hits.length) % hits.length;
        paint();
        hits[index].scrollIntoView({ block: 'center', behavior: 'smooth' });
    };

    const search = () => {
        hits = highlight(body, input.value.trim());
        index = 0;
        paint();
        if (hits.length) hits[0].scrollIntoView({ block: 'center', behavior: 'smooth' });
    };

    const open = () => {
        bar.hidden = false;
        input.focus();
        input.select();
    };

    const close = () => {
        bar.hidden = true;
        clearHighlights(body);
        hits = [];
        input.value = '';
        count.textContent = '';
    };

    openers.forEach((button) => button.addEventListener('click', open));
    bar.querySelector('[data-find-close]')?.addEventListener('click', close);
    bar.querySelector('[data-find-prev]')?.addEventListener('click', () => goTo(index - 1));
    bar.querySelector('[data-find-next]')?.addEventListener('click', () => goTo(index + 1));

    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(search, DEBOUNCE_MS);
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            // Search immediately if the debounce has not fired yet, else step on.
            clearTimeout(timer);
            if (hits.length === 0) search();
            else goTo(event.shiftKey ? index - 1 : index + 1);
        }

        if (event.key === 'Escape') close();
    });

    // "/" opens it, the way it does on GitHub -- but not while typing somewhere else.
    document.addEventListener('keydown', (event) => {
        if (event.key !== '/' || event.metaKey || event.ctrlKey || event.altKey) return;

        const active = document.activeElement;
        if (active?.matches('input, textarea, select, [contenteditable]')) return;

        event.preventDefault();
        open();
    });
};
