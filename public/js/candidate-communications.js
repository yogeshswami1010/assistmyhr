(() => {
    'use strict';
    const root = document.getElementById('candidate-communications');
    if (!root) return;
    const el = id => document.getElementById('cc-' + id);
    let channel = 'email', recipients = [], templates = [], sending = false, opening = false;
    const picker = el('recipient-picker');
    const drafts = {email: '', sms: ''};
    const selection = () => {
        if (typeof window.ccSelection === 'function') return window.ccSelection();
        return Array.from(document.querySelectorAll('.cc-select:checked')).map(box => ({type: box.dataset.type, id: Number(box.value)}));
    };
    const feedback = message => { el('feedback').textContent = message; };
    window.ccRefreshSelection = () => {
        const count = selection().length;
        el('count').textContent = count;
        const toolbar = root.querySelector('.cc-toolbar');
        if (toolbar) toolbar.hidden = toolbar.dataset.enabled === '0' || count === 0;
        root.querySelectorAll('[data-cc-open]').forEach(button => { button.disabled = count === 0 || count > 100; });
        document.querySelectorAll('.cc-all').forEach(box => {
            const rows = Array.from((box.closest('table') || document).querySelectorAll('.cc-select'));
            box.checked = rows.length > 0 && rows.every(row => row.checked);
            box.indeterminate = rows.some(row => row.checked) && !box.checked;
        });
    };
    async function request(url, data) {
        const multipart = data instanceof FormData;
        const response = await fetch(url, {method: data ? 'POST' : 'GET', headers: {
            'Accept': 'application/json', ...(!multipart ? {'Content-Type': 'application/json'} : {}), 'X-CSRF-TOKEN': root.dataset.token,
        }, ...(data ? {body: multipart ? data : JSON.stringify(data)} : {})});
        const result = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Request failed. Refresh the page and check your connection.');
        return result;
    }
    async function loadTemplates() {
        const data = await request(root.dataset.templatesUrl);
        templates = data.templates;
        if (el('signature')) {
            el('signature-preview').textContent = data.signature || (data.signature_image_url ? '' : 'No signature saved. Add one in My Profile.');
            const signatureImage = el('signature-image');
            signatureImage.hidden = !data.signature_image_url;
            if (data.signature_image_url) signatureImage.src = data.signature_image_url;
            else signatureImage.removeAttribute('src');
            const htmlPreview = el('signature-html');
            htmlPreview.hidden = !data.signature_html;
            htmlPreview.srcdoc = '<meta http-equiv="Content-Security-Policy" content="default-src &apos;none&apos;; img-src https: http:; style-src &apos;unsafe-inline&apos;">' + (data.signature_html || '');
            el('signature-preview').hidden = !!data.signature_html;
            if (data.signature_html) signatureImage.hidden = true;
            el('signature').hidden = channel !== 'email';
        }
        // Keep earlier browser-only AI Search templates available for saving to the account.
        try {
            const legacy = JSON.parse(localStorage.getItem('ai_email_templates') || '[]');
            if (Array.isArray(legacy)) legacy.forEach((item, index) => {
                if (item && typeof item.name === 'string' && typeof item.subject === 'string' && typeof item.message === 'string' && !templates.some(saved => saved.name === item.name)) {
                    templates.push({...item, id: 'browser-' + index});
                }
            });
        } catch (_) { /* Storage may be unavailable. Server templates still work. */ }
        el('template').replaceChildren(new Option('Choose a template', ''));
        templates.forEach(template => el('template').add(new Option(template.name + (String(template.id).startsWith('browser-') ? ' (browser template)' : ''), template.id)));
    }
    window.ccOpen = async (nextChannel, selectedRecipients = null) => {
        if (sending || opening) return;
        const selected = selectedRecipients ?? selection();
        const chooseRecipient = picker && nextChannel === 'email' && selectedRecipients?.length === 0;
        if ((!selected.length && !chooseRecipient) || selected.length > 100) return;
        opening = true;
        drafts[channel] = el('message').value;
        channel = nextChannel;
        el('message').value = drafts[channel];
        recipients = [];
        el('title').textContent = selectedRecipients ? (channel === 'email' ? 'Send email' : 'Send SMS') : (channel === 'email' ? 'Bulk email' : 'Bulk SMS');
        el('send').textContent = selectedRecipients ? 'Send message' : 'Send to selected candidates';
        el('email-fields').hidden = channel !== 'email';
        if (el('attachment-fields')) {
            el('attachment-fields').hidden = channel !== 'email';
            el('attachments').value = '';
        }
        if (el('signature')) el('signature').hidden = true;
        el('template-panel').hidden = channel !== 'email';
        el('subject').required = channel === 'email';
        el('message').maxLength = channel === 'sms' ? 1600 : 10000;
        el('summary').textContent = 'Checking selected candidates…';
        el('recipients').replaceChildren();
        feedback('');
        el('send').disabled = true;
        if (chooseRecipient) {
            el('recipient-query').value = '';
            el('recipient-status').textContent = '';
            el('recipient-results').replaceChildren();
            el('recipient-results').hidden = true;
        }
        el('dialog').showModal();
        try {
            if (chooseRecipient) {
                el('recipient-query').focus();
                await loadTemplates();
                return;
            }
            const preview = await request(root.dataset.previewUrl, {channel, recipients: selected});
            recipients = preview.recipients.filter(recipient => !recipient.reason);
            preview.recipients.forEach(recipient => {
                const item = document.createElement('li');
                item.textContent = recipient.name + ' — ' + (recipient.reason || recipient.address);
                el('recipients').append(item);
            });
            el('summary').textContent = recipients.length + ' recipients ready; ' + (selected.length - recipients.length) + ' skipped (see recipient details).';
            el('send').disabled = recipients.length === 0;
            if (channel === 'email') await loadTemplates();
        } catch (error) { feedback(error.message); }
        finally { opening = false; }
    };

    if (picker) {
        const query = el('recipient-query');
        const results = el('recipient-results');
        const status = el('recipient-status');
        let timer;
        let lookup;

        function clearLookup() {
            clearTimeout(timer);
            lookup?.abort();
            results.replaceChildren();
            results.hidden = true;
        }

        query.addEventListener('input', () => {
            clearLookup();
            recipients = [];
            el('send').disabled = true;
            const term = query.value.trim();
            status.textContent = '';
            if (term.length < 2) return;

            timer = setTimeout(async () => {
                const search = new AbortController();
                lookup = search;
                const url = new URL(picker.dataset.url);
                url.searchParams.set('q', term);
                status.textContent = 'Searching…';
                try {
                    const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: search.signal });
                    if (!response.ok) throw new Error('Search failed');
                    const data = await response.json();
                    if (search.signal.aborted) return;
                    for (const candidate of data.recipients) {
                        const option = document.createElement('button');
                        option.type = 'button';
                        option.textContent = [candidate.full_name, candidate.email, candidate.job_title].filter(Boolean).join(' · ');
                        option.addEventListener('click', async () => {
                            results.hidden = true;
                            query.value = candidate.email;
                            query.focus();
                            status.textContent = 'Checking recipient…';
                            try {
                                const preview = await request(root.dataset.previewUrl, { channel: 'email', recipients: [{ type: 'application', id: candidate.id }] });
                                if (search.signal.aborted || !el('dialog').open) return;
                                const [recipient] = preview.recipients;
                                status.textContent = recipient.reason || `Selected ${recipient.name}`;
                                if (!recipient.reason) {
                                    recipients = [recipient];
                                    el('send').disabled = false;
                                }
                            } catch (error) {
                                if (!search.signal.aborted && el('dialog').open) status.textContent = error.message;
                            }
                        });
                        results.append(option);
                    }
                    results.hidden = !data.recipients.length;
                    status.textContent = data.recipients.length ? 'Choose a recipient.' : 'No matching candidates.';
                } catch {
                    if (!search.signal.aborted) status.textContent = 'Could not search for candidates. Try again.';
                }
            }, 250);
        });
        query.addEventListener('keydown', event => {
            if (event.key === 'Enter' || (event.key === 'ArrowDown' && !results.hidden)) {
                event.preventDefault();
                if (!results.hidden) results.querySelector('button')?.focus();
            }
        });
        el('dialog').addEventListener('close', clearLookup);
    }
    root.querySelectorAll('[data-cc-open]').forEach(button => button.addEventListener('click', () => window.ccOpen(button.dataset.ccOpen)));
    document.addEventListener('change', event => {
        if (event.target.matches('.cc-all')) {
            (event.target.closest('table') || document).querySelectorAll('.cc-select').forEach(box => { box.checked = event.target.checked; });
        }
        if (event.target.matches('.cc-all,.cc-select,.ai-result-select')) window.ccRefreshSelection();
    });
    if (window.jQuery) window.jQuery(document).on('draw.dt ajaxComplete', window.ccRefreshSelection);
    el('template').addEventListener('change', () => {
        const template = templates.find(item => String(item.id) === el('template').value);
        if (!template) return;
        el('subject').value = template.subject;
        el('message').value = template.message;
        el('template-name').value = template.name;
    });
    el('save-template').addEventListener('click', async () => {
        const data = {name: el('template-name').value.trim(), subject: el('subject').value.trim(), message: el('message').value.trim()};
        if (!data.name || !data.subject || !data.message) return feedback('Enter a template name, subject, and message.');
        el('save-template').disabled = true;
        try {
            await request(root.dataset.templatesUrl, data);
            await loadTemplates();
            feedback('Email template saved to your account.');
        } catch (error) { feedback(error.message); }
        finally { el('save-template').disabled = false; }
    });
    ['close', 'close-top'].forEach(id => el(id).addEventListener('click', () => { if (!sending) el('dialog').close(); }));
    el('dialog').addEventListener('cancel', event => { if (sending) event.preventDefault(); });
    el('form').addEventListener('submit', async event => {
        event.preventDefault();
        if (sending || !recipients.length) return;
        const message = el('message').value.trim(), subject = el('subject').value.trim();
        if (!message || (channel === 'email' && !subject)) return feedback('Enter the subject and message before sending.');
        const files = channel === 'email' ? Array.from(el('attachments')?.files ?? []) : [];
        if (files.length > 3 || files.some(file => file.size > 2 * 1024 * 1024)) return feedback('Choose up to 3 attachments, 2 MB each.');
        sending = true;
        const controls = Array.from(el('form').querySelectorAll('button,input,select,textarea'));
        controls.forEach(control => { control.disabled = true; });
        let sent = 0, failed = 0, skipped = 0;
        const problems = [];
        // One recipient per request avoids a bulk HTTP timeout after partial delivery.
        for (let index = 0; index < recipients.length; index++) {
            const recipient = recipients[index];
            feedback('Sending ' + (index + 1) + ' of ' + recipients.length + '… Keep this window open.');
            try {
                const payload = {channel, subject, message, source: root.dataset.source};
                let data = {...payload, recipients: [{type: recipient.type, id: recipient.id}]};
                if (files.length) {
                    data = new FormData();
                    for (const [key, value] of Object.entries(payload)) data.append(key, value);
                    data.append('recipients[0][type]', recipient.type);
                    data.append('recipients[0][id]', recipient.id);
                    for (const file of files) data.append('attachments[]', file);
                }
                const response = await request(root.dataset.sendUrl, data);
                const result = response.results[0];
                if (result.status === 'sent') sent++;
                else {
                    if (result.status === 'skipped') skipped++; else failed++;
                    problems.push(recipient.name + ': ' + result.reason);
                }
            } catch (error) {
                problems.push(recipient.name + ': delivery is unconfirmed. ' + error.message + ' Check before retrying. ' + (recipients.length - index - 1) + ' remaining recipients were not attempted.');
                break;
            }
        }
        feedback(sent + ' sent, ' + failed + ' failed, ' + skipped + ' skipped.\n' + problems.join('\n'));
        const emailSucceeded = channel === 'email' && sent > 0 && sent === recipients.length && problems.length === 0;
        sending = false;
        recipients = [];
        controls.forEach(control => { control.disabled = false; });
        el('send').disabled = true;
        if (emailSucceeded) el('dialog').close();
    });
    window.addEventListener('beforeunload', event => { if (sending) { event.preventDefault(); event.returnValue = ''; } });
    window.ccRefreshSelection();
})();
