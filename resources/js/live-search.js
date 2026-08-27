/**
 * Live search for the notes list.
 *
 * Progressive enhancement: the search box is a plain GET form that works with this file
 * absent. All this does is intercept it, fetch the list fragment that
 * NoteController@index renders for ?partial=1, and swap it in.
 */

const DEBOUNCE_MS = 250;

export const initLiveSearch = () => {
    const form = document.querySelector('[data-live-search]');
    const list = document.getElementById('note-list');
    if (!form || !list) return;

    const input = form.querySelector('input[name="q"]');
    const spinner = form.querySelector('[data-search-spinner]');
    const clear = form.querySelector('[data-search-clear]');

    let timer = null;
    let inFlight = null;

    const currentParams = () => {
        const params = new URLSearchParams(new FormData(form));

        // Drop empties so the address bar stays clean and "?q=" never lingers.
        for (const [key, value] of [...params]) {
            if (value.trim() === '') params.delete(key);
        }

        return params;
    };

    const run = async () => {
        const params = currentParams();

        // A slow response for "lar" must not land after a fast one for "laravel",
        // so the previous request is cancelled rather than merely ignored.
        inFlight?.abort();
        inFlight = new AbortController();

        if (spinner) spinner.hidden = false;
        list.setAttribute('aria-busy', 'true');

        const query = params.toString();

        try {
            const response = await fetch(
                `${form.action}?${query}${query ? '&' : ''}partial=1`,
                { signal: inFlight.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } }
            );

            if (!response.ok) throw new Error(String(response.status));

            list.innerHTML = await response.text();

            // Keep the address bar in step so a refresh, a bookmark or a copied link
            // reproduces what is on screen. replaceState, not pushState: every
            // keystroke would otherwise become a separate back-button entry.
            window.history.replaceState({}, '', query ? `${form.action}?${query}` : form.action);

            if (clear) clear.classList.toggle('hidden', query === '');
        } catch (error) {
            if (error.name === 'AbortError') return; // superseded, not a failure
            // Fall back to a real navigation rather than leaving a stale list on screen.
            form.submit();
        } finally {
            if (spinner) spinner.hidden = true;
            list.setAttribute('aria-busy', 'false');
        }
    };

    const schedule = () => {
        clearTimeout(timer);
        timer = setTimeout(run, DEBOUNCE_MS);
    };

    input.addEventListener('input', schedule);

    // Enter searches immediately instead of reloading the whole page.
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(timer);
        run();
    });

    // Escape empties the box and brings the full list back.
    input.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || input.value === '') return;
        input.value = '';
        clearTimeout(timer);
        run();
    });

    clear?.addEventListener('click', (event) => {
        event.preventDefault();
        input.value = '';
        clearTimeout(timer);
        run();
        input.focus();
    });
};
