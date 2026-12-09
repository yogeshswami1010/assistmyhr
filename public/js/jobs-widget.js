async function initializeLocations(form) {
    const country = form.elements.namedItem('country');
    if (!country) return;

    const state = form.elements.namedItem('state');
    const paths = ['countries', 'states'];
    const datasets = await Promise.all(paths.map(async name => {
        const response = await fetch(new URL('../country-state-city/' + name + '.json', widgetScript));
        if (!response.ok) throw new Error('Could not load locations.');
        return (await response.json())[name];
    }));
    const [countries, states] = datasets;
    countries.forEach(item => country.add(new Option(item.name, item.id)));
    country.addEventListener('change', () => {
        state.replaceChildren(new Option('Select state or province', ''));
        states.filter(item => String(item.country_id) === country.value)
            .forEach(item => state.add(new Option(item.name, item.id)));
    });
}

const widgetScript = document.currentScript.src;
document.querySelectorAll('[data-apply]').forEach(button => {
    button.addEventListener('click', async () => {
        const panel = document.getElementById(button.getAttribute('aria-controls'));
        panel.hidden = !panel.hidden;
        const triggers = document.querySelectorAll('[aria-controls="' + panel.id + '"]');
        triggers.forEach(trigger => trigger.setAttribute('aria-expanded', String(!panel.hidden)));
        if (panel.hidden) return;
        const existing = panel.querySelector('input, [data-success]');
        if (existing) {
            existing.focus();
            return;
        }

        const status = panel.querySelector('[data-load-status]');
        status.textContent = 'Loading application…';
        triggers.forEach(trigger => { trigger.disabled = true; });
        try {
            // Append to the signed query without rewriting its original encoding.
            const url = location.pathname + location.search + '&apply=' + encodeURIComponent(button.dataset.apply);
            const response = await fetch(url);
            if (!response.ok) throw new Error('Application form unavailable.');
            const template = document.createElement('template');
            template.innerHTML = await response.text();
            const form = template.content.querySelector('form.widget-form');
            if (!form) throw new Error('Application form unavailable.');
            await initializeLocations(form);
            form.addEventListener('submit', submitApplication);
            status.replaceWith(form);
            form.querySelector('input')?.focus();
        } catch {
            status.textContent = 'The application form could not load. Close it and try again.';
        } finally {
            triggers.forEach(trigger => { trigger.disabled = false; });
        }
    });
});

async function submitApplication(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const submit = form.querySelector('[type="submit"]');
    if (submit.disabled) return;
    const error = form.querySelector('[role="alert"]');
    const originalLabel = submit.textContent;
    error.hidden = true;
    submit.disabled = true;
    submit.textContent = 'Submitting application…';
    form.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: {Accept: 'application/json'},
            body: new FormData(form),
        });
        const result = response.headers.get('Content-Type')?.includes('application/json')
            ? await response.json() : {};
        if (!response.ok || result.status !== 'success') {
            const message = response.status === 422
                ? Object.values(result.errors || {}).flat().join(' ')
                : response.status === 404 ? 'This job is no longer accepting applications.'
                : response.status === 403 ? 'This form expired. Reload the careers page to reopen it.' : '';
            error.textContent = message || 'Could not submit the application. Please try again.';
            error.hidden = false;
            return;
        }
        const confirmation = document.createElement('p');
        confirmation.dataset.success = '';
        confirmation.setAttribute('role', 'status');
        confirmation.tabIndex = -1;
        confirmation.textContent = 'Application submitted. Thank you for applying.';
        confirmation.className = 'widget-confirmation';
        document.body.replaceChildren(confirmation);
        confirmation.focus();
    } catch {
        error.textContent = 'We could not confirm the submission. Check for a confirmation email before trying again.';
        error.hidden = false;
    } finally {
        submit.disabled = false;
        submit.textContent = originalLabel;
        form.removeAttribute('aria-busy');
    }
}

document.querySelectorAll('[data-view-job]').forEach(button => {
    button.addEventListener('click', () => {
        // Leave the signed parameters byte-for-byte intact.
        location.assign(location.pathname + location.search + '&job=' + encodeURIComponent(button.dataset.viewJob));
    });
});

document.querySelector('[data-back-to-jobs]')?.addEventListener('click', () => {
    const query = location.search.slice(1).split('&').filter(parameter => !parameter.startsWith('job='));
    location.assign(location.pathname + '?' + query.join('&'));
});
