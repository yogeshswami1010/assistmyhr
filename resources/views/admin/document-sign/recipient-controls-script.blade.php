<script>
document.querySelectorAll('[data-signing-recipients]').forEach(fieldset => {
    const rows = fieldset.querySelector('[data-extra-signers]');
    const add = fieldset.querySelector('[data-add-signer]');
    const addMe = fieldset.querySelector('[data-add-me]');
    const sequential = fieldset.querySelector('input[type="checkbox"]');
    const template = fieldset.querySelector('template');
    const feedback = fieldset.querySelector('[data-recipient-feedback]');

    function updateOrder() {
        fieldset.querySelector('[data-primary-label]').textContent = sequential.checked ? '1.' : 'Primary recipient';
        fieldset.querySelector('[data-order-help]').textContent = sequential.checked
            ? 'Each recipient gets the document after the previous recipient finishes.'
            : 'Zoho sends the request without a signing order.';
        Array.from(rows.children).forEach((row, index) => {
            row.querySelector('[data-signer-number]').textContent = 'Recipient ' + (index + 2);
            row.querySelector('[data-order-controls]').classList.toggle('hidden', !sequential.checked);
            row.querySelector('[data-move-up]').disabled = index === 0;
            row.querySelector('[data-move-down]').disabled = index === rows.children.length - 1;
            row.querySelectorAll('[data-signer-field]').forEach(input => {
                input.name = 'additional_signers[' + index + '][' + input.dataset.signerField + ']';
            });
        });
        add.disabled = rows.children.length >= 9;
        addMe.disabled = add.disabled || !addMe.dataset.email;
    }

    function addRecipient(email = '', name = '') {
        if (add.disabled) return;
        const row = template.content.firstElementChild.cloneNode(true);
        const emailInput = row.querySelector('[data-signer-field="email"]');
        emailInput.value = email;
        row.querySelector('[data-signer-field="name"]').value = name;
        row.querySelector('[data-move-up]').addEventListener('click', () => {
            if (row.previousElementSibling) rows.insertBefore(row, row.previousElementSibling);
            updateOrder();
            emailInput.focus();
        });
        row.querySelector('[data-move-down]').addEventListener('click', () => {
            if (row.nextElementSibling) rows.insertBefore(row.nextElementSibling, row);
            updateOrder();
            emailInput.focus();
        });
        row.querySelector('[data-remove-signer]').addEventListener('click', () => {
            row.remove();
            updateOrder();
            add.focus();
        });
        rows.append(row);
        feedback.hidden = true;
        updateOrder();
        emailInput.focus();
    }

    add.addEventListener('click', () => addRecipient());
    addMe.addEventListener('click', () => {
        const primaryEmail = fieldset.dataset.primaryEmail || fieldset.form.elements.namedItem('client_email')?.value || '';
        const emails = [primaryEmail, ...Array.from(rows.querySelectorAll('[data-signer-field="email"]'), input => input.value)];
        if (emails.some(email => email.trim().toLowerCase() === addMe.dataset.email.trim().toLowerCase())) {
            feedback.textContent = 'You are already on the recipient list.';
            feedback.hidden = false;
            return;
        }
        addRecipient(addMe.dataset.email, addMe.dataset.name);
    });
    sequential.addEventListener('change', updateOrder);
    updateOrder();
});
</script>
