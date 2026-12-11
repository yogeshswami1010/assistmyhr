document.querySelectorAll('[data-signing-recipients]').forEach(fieldset => {
    const rows = fieldset.querySelector('[data-extra-signers]');
    const add = fieldset.querySelector('[data-add-signer]');
    const template = fieldset.querySelector('template');

    function updateOrder() {
        Array.from(rows.children).forEach((row, index) => {
            row.querySelector('[data-signer-number]').textContent = 'Signer ' + (index + 2);
            row.querySelectorAll('[data-signer-field]').forEach(input => {
                input.name = 'additional_signers[' + index + '][' + input.dataset.signerField + ']';
            });
        });
        add.disabled = rows.children.length >= 9;
    }

    add.addEventListener('click', () => {
        if (add.disabled) return;
        const row = template.content.firstElementChild.cloneNode(true);
        row.querySelector('[data-remove-signer]').addEventListener('click', () => {
            row.remove();
            updateOrder();
            add.focus();
        });
        rows.append(row);
        updateOrder();
        row.querySelector('[data-signer-field="email"]').focus();
    });
});
