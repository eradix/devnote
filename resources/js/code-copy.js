/**
 * Adds a language label and a copy button to every rendered code block.
 *
 * Runs over the read view, and again over the editor's preview pane each time it
 * re-renders -- the pane replaces its own innerHTML on every keystroke, so anything
 * attached to the old nodes is thrown away with them.
 */

const copyText = async (text) => {
    // navigator.clipboard needs a secure context. localhost counts as one, but a note
    // app served over plain http on a LAN address would not, hence the fallback.
    if (navigator.clipboard && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch {
            // fall through
        }
    }

    const scratch = document.createElement('textarea');
    scratch.value = text;
    scratch.setAttribute('readonly', '');
    scratch.style.position = 'fixed';
    scratch.style.opacity = '0';
    document.body.appendChild(scratch);
    scratch.select();

    let copied = false;
    try {
        copied = document.execCommand('copy');
    } catch {
        copied = false;
    }

    document.body.removeChild(scratch);
    return copied;
};

const languageOf = (code) => {
    const match = [...code.classList].find((name) => name.startsWith('language-'));
    return match ? match.replace('language-', '') : '';
};

const decorate = (pre) => {
    const code = pre.querySelector('code');
    if (!code) return;

    const shell = document.createElement('div');
    shell.dataset.codeBlock = '';
    shell.className = 'group relative';

    pre.replaceWith(shell);
    shell.appendChild(pre);

    const language = languageOf(code);
    if (language) {
        const label = document.createElement('span');
        label.className = 'code-lang-label';
        label.textContent = language;
        shell.appendChild(label);
        shell.dataset.hasLabel = '';
    }

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'code-copy-btn';
    button.textContent = 'Copy';

    button.addEventListener('click', async () => {
        const ok = await copyText(code.textContent.replace(/\n$/, ''));

        button.textContent = ok ? 'Copied' : 'Press Ctrl+C';
        button.classList.add('is-pinned');
        button.classList.toggle('is-copied', ok);

        setTimeout(() => {
            button.textContent = 'Copy';
            button.classList.remove('is-pinned', 'is-copied');
        }, 1600);
    });

    shell.appendChild(button);
};

export const initCodeCopy = (root = document) => {
    root.querySelectorAll('pre').forEach((pre) => {
        if (pre.closest('[data-code-block]')) return; // already decorated
        decorate(pre);
    });
};
