// Analyses found postings one request at a time, so a long run shows progress
// and never hits a server timeout. Leaving the page stops it; the rest stay
// pending for next time.
const queue = document.querySelector('[data-analyse-queue]');

if (queue) {
    const button = queue.querySelector('[data-analyse-start]');
    const progress = queue.querySelector('[data-analyse-progress]');
    const token = document.querySelector('meta[name="csrf-token"]').content;

    const run = async () => {
        const rows = [...queue.querySelectorAll('[data-analyse-url]')].slice(0, Number(queue.dataset.limit));
        let saved = 0;

        button.disabled = true;

        for (const [index, row] of rows.entries()) {
            const state = row.querySelector('[data-analyse-state]');

            progress.textContent = `Analysing ${index + 1} of ${rows.length}. ${saved} saved so far. Keep this page open.`;
            state.textContent = 'Analysing…';

            try {
                const response = await fetch(row.dataset.analyseUrl, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token },
                });
                const body = await response.json();

                // Errors here (no API key, provider down) would repeat for every job.
                if (! response.ok) {
                    throw new Error(body.message);
                }

                state.textContent = body.verdict ?? 'Unreadable reply';
                saved += body.verdict === 'apply' ? 1 : 0;
            } catch (error) {
                state.textContent = '';
                progress.textContent = error.message || 'The analysis stopped unexpectedly. Try again.';
                button.disabled = false;

                return;
            }
        }

        window.location.reload();
    };

    button.addEventListener('click', run);

    if (queue.hasAttribute('data-autostart')) {
        run();
    }
}
