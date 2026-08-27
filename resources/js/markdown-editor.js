/**
 * Markdown formatting toolbar.
 *
 * Every button in resources/views/notes/_toolbar.blade.php declares what it inserts via
 * data attributes, so this file never needs a per-button branch:
 *
 *   data-wrap="**"          wrap the selection (or the word under the caret)
 *   data-line-prefix="## "  toggle a prefix on every selected line
 *   data-block="..."        insert a standalone block on its own lines
 *   data-link / data-image  wrap the selection as a link or image
 */

const dispatchInput = (field) => {
    // The editor's autosave and preview both listen for 'input'. Programmatic value
    // changes do not fire it on their own, so it has to be raised by hand.
    field.dispatchEvent(new Event('input', { bubbles: true }));
};

const selectedLines = (field) => {
    const value = field.value;
    const start = value.lastIndexOf('\n', field.selectionStart - 1) + 1;
    let end = value.indexOf('\n', field.selectionEnd);
    if (end === -1) end = value.length;

    return { start, end, text: value.slice(start, end) };
};

const replaceRange = (field, start, end, text, selectFrom, selectTo) => {
    field.setRangeText(text, start, end, 'preserve');
    field.focus();
    if (selectFrom !== undefined) {
        field.setSelectionRange(selectFrom, selectTo ?? selectFrom);
    }
    dispatchInput(field);
};

/** Wrap the selection in a marker, or unwrap it if it is already wrapped. */
const wrap = (field, marker) => {
    let { selectionStart: start, selectionEnd: end } = field;
    const value = field.value;

    // Nothing selected: act on the word the caret sits in, which is what every other
    // editor does and saves a double-click before every bold.
    if (start === end) {
        while (start > 0 && /\S/.test(value[start - 1])) start--;
        while (end < value.length && /\S/.test(value[end])) end++;
    }

    const selected = value.slice(start, end);
    const before = value.slice(start - marker.length, start);
    const after = value.slice(end, end + marker.length);

    if (before === marker && after === marker) {
        replaceRange(field, start - marker.length, end + marker.length, selected,
            start - marker.length, end - marker.length);
        return;
    }

    if (selected.startsWith(marker) && selected.endsWith(marker) && selected.length > marker.length * 2) {
        const inner = selected.slice(marker.length, -marker.length);
        replaceRange(field, start, end, inner, start, start + inner.length);
        return;
    }

    replaceRange(field, start, end, marker + selected + marker,
        start + marker.length, end + marker.length);
};

/** Toggle a line prefix such as "## " or "- " across every selected line. */
const linePrefix = (field, prefix) => {
    const { start, end, text } = selectedLines(field);
    const lines = text.split('\n');

    // Headings are exclusive: applying H2 to an H1 line should replace it, not stack up
    // as "## # ". Any existing heading marker is stripped first.
    const isHeading = /^#+ $/.test(prefix);
    const alreadyApplied = lines.every((line) => line.startsWith(prefix));

    const updated = lines.map((line) => {
        let stripped = isHeading ? line.replace(/^#{1,6} /, '') : line;

        if (alreadyApplied) {
            return stripped.startsWith(prefix) ? stripped.slice(prefix.length) : stripped;
        }

        if (!isHeading && stripped.startsWith(prefix)) {
            return stripped;
        }

        return prefix + stripped;
    }).join('\n');

    replaceRange(field, start, end, updated, start, start + updated.length);
};

/** Drop a standalone block in, making sure it sits on its own lines. */
const block = (field, text, cursorOffset) => {
    const { selectionStart: start, selectionEnd: end } = field;
    const value = field.value;

    const needsLeading = start > 0 && !value.slice(0, start).endsWith('\n\n');
    const needsTrailing = end < value.length && !value.slice(end).startsWith('\n');

    const payload = (needsLeading ? '\n\n' : '') + text + (needsTrailing ? '\n' : '');
    const caret = start + (needsLeading ? 2 : 0) + (cursorOffset ?? text.length);

    replaceRange(field, start, end, payload, caret);
};

const linkOrImage = (field, isImage) => {
    const { selectionStart: start, selectionEnd: end } = field;
    const selected = field.value.slice(start, end);
    const label = selected || (isImage ? 'alt text' : 'text');
    const text = (isImage ? '![' : '[') + label + '](url)';

    // Leave "url" selected so the next thing typed replaces it.
    const urlStart = start + text.length - 4;
    replaceRange(field, start, end, text, urlStart, urlStart + 3);
};

const apply = (field, button) => {
    if (button.dataset.wrap !== undefined) return wrap(field, button.dataset.wrap);
    if (button.dataset.linePrefix !== undefined) return linePrefix(field, button.dataset.linePrefix);
    if (button.dataset.block !== undefined) {
        const offset = button.dataset.cursorOffset;
        return block(field, button.dataset.block, offset ? Number(offset) : undefined);
    }
    if (button.dataset.link !== undefined) return linkOrImage(field, false);
    if (button.dataset.image !== undefined) return linkOrImage(field, true);
};

export const initMarkdownToolbars = () => {
    document.querySelectorAll('.markdown-toolbar').forEach((toolbar) => {
        const field = document.getElementById(toolbar.dataset.target);
        if (!field) return;

        const panel = toolbar.parentElement.querySelector('[data-cheatsheet-panel]');

        toolbar.addEventListener('click', (event) => {
            const button = event.target.closest('button');
            if (!button) return;

            if (button.dataset.cheatsheet !== undefined) {
                if (panel) panel.hidden = !panel.hidden;
                return;
            }

            apply(field, button);
        });

        // Keyboard shortcuts, matching what people already have in their fingers.
        field.addEventListener('keydown', (event) => {
            if (!(event.metaKey || event.ctrlKey)) return;

            const key = event.key.toLowerCase();
            const shortcuts = {
                b: () => wrap(field, '**'),
                i: () => wrap(field, '*'),
                e: () => wrap(field, '`'),
                k: () => linkOrImage(field, false),
                h: event.shiftKey ? () => wrap(field, '==') : null,
                1: () => linePrefix(field, '# '),
                2: () => linePrefix(field, '## '),
                3: () => linePrefix(field, '### '),
            };

            const action = shortcuts[key];
            if (!action) return;

            event.preventDefault();
            action();
        });

        // Enter on a list line continues the list, and on an empty item ends it.
        field.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter' || event.shiftKey) return;

            const { start, text } = selectedLines(field);
            const match = text.match(/^(\s*)([-*+] \[[ xX]\] |[-*+] |\d+\. )(.*)$/);
            if (!match) return;

            const [, indent, marker, content] = match;
            event.preventDefault();

            if (content.trim() === '') {
                replaceRange(field, start, start + text.length, '', start);
                return;
            }

            // A numbered list continues counting rather than repeating "1.".
            const next = /^\d+\. $/.test(marker)
                ? `${parseInt(marker, 10) + 1}. `
                : marker.replace(/\[[xX]\]/, '[ ]');

            const caret = field.selectionStart;
            replaceRange(field, caret, caret, '\n' + indent + next, caret + 1 + indent.length + next.length);
        });
    });
};
