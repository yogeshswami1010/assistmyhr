(() => {
    const terminal = new Set(['completed', 'declined', 'rejected', 'expired', 'recalled']);
    const pending = () => [...document.querySelectorAll('[data-signing-watch]')]
        .filter(node => !terminal.has(node.dataset.signingState));
    if (!pending().length) return;

    let busy = false;
    let next = 0;
    const timer = window.setInterval(refresh, 30000);
    document.addEventListener('visibilitychange', refresh);
    refresh();

    async function refresh() {
        const rows = pending();
        if (!rows.length) {
            window.clearInterval(timer);
            document.removeEventListener('visibilitychange', refresh);
            return;
        }
        if (busy || document.hidden) return;

        busy = true;
        try {
            const forms = rows.map(row => row.querySelector('[data-signing-sync]')).filter(Boolean);
            if (forms.length) {
                const count = Math.min(forms.length, 3);
                await Promise.allSettled(Array.from({length: count}, (_, index) => {
                    const form = forms[(next + index) % forms.length];
                    return fetch(form.action, {
                        method: 'POST',
                        headers: {Accept: 'application/json'},
                        body: new FormData(form),
                        redirect: 'error',
                    });
                }));
                next = (next + count) % forms.length;
            }
            const response = await fetch(window.location.href, {cache: 'no-store'});
            if (!response.ok || response.redirected) return;
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const incoming = new Map([...page.querySelectorAll('[data-signing-watch]')]
                .map(node => [node.dataset.signingWatch, node]));
            rows.forEach(row => {
                const replacement = incoming.get(row.dataset.signingWatch);
                if (replacement && row.dataset.signingState !== replacement.dataset.signingState && !row.contains(document.activeElement)) {
                    row.replaceWith(replacement);
                }
            });
        } catch {
            // The next scheduled check can recover from temporary network errors.
        } finally {
            busy = false;
        }
    }
})();
