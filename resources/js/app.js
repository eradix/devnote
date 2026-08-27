import { initMarkdownToolbars } from './markdown-editor';
import { initCodeCopy } from './code-copy';
import { initLiveSearch } from './live-search';
import { initFindInNote } from './find-in-note';

// The editor's preview pane is rendered by an inline script in edit.blade.php, which
// needs to re-run this after each refresh. Vite modules are scoped, so it is exposed.
window.initCodeCopy = initCodeCopy;

document.addEventListener('DOMContentLoaded', () => {
    initMarkdownToolbars();
    initCodeCopy();
    initLiveSearch();
    initFindInNote();
});
