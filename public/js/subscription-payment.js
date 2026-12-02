(() => {
    const button = document.getElementById('subscription-pay');
    if (!button) return;

    const form = button.form;
    const status = document.getElementById('subscription-payment-status');
    const seats = document.getElementById('seat-count');
    const autoRenew = document.getElementById('subscription-auto-renew');
    let checkoutToken;
    let transactionId;

    async function post(url, data) {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': form.elements._token.value,
            },
            body: JSON.stringify(data),
        });
        const result = await response.json().catch(() => null);
        if (!response.ok) {
            const fallback = {
                401: 'Sign in again to continue.',
                419: 'Your session expired. Refresh this page and try again.',
                500: 'The billing server encountered an error. Contact support if this continues.',
                503: 'Online checkout is temporarily unavailable.',
            };
            const message = response.status === 500 ? null : result?.message;
            throw new Error(message || fallback[response.status] || `Billing request failed (HTTP ${response.status}).`);
        }
        if (!result) throw new Error('The billing server returned an unexpected response. Refresh this page and try again.');
        return result;
    }

    async function confirm() {
        button.disabled = true;
        status.textContent = 'Verifying your payment…';
        try {
            const result = await post(button.dataset.confirm, { transaction_id: transactionId });
            window.location.assign(result.redirect);
        } catch (error) {
            status.textContent = error.message;
            button.textContent = 'Check payment again';
            button.disabled = false;
        }
    }

    button.addEventListener('click', async () => {
        if (transactionId) {
            await confirm();
            return;
        }

        const plan = form.querySelector('input[name="plan_id"]:checked') ||
            document.querySelector('input[form="subscription-request"][name="plan_id"]:checked');
        if (!plan || !seats.reportValidity()) return;
        if (typeof window.appendHelcimPayIframe !== 'function') {
            status.textContent = 'Card checkout could not load. Refresh the page to retry.';
            return;
        }

        button.disabled = true;
        status.textContent = 'Opening secure checkout…';
        try {
            const result = await post(button.dataset.checkout, {
                plan_id: plan.value,
                seat_count: seats.value,
                auto_renew: autoRenew?.checked ?? false,
            });
            checkoutToken = result.checkoutToken;
            window.appendHelcimPayIframe(checkoutToken);
            status.textContent = '';
        } catch (error) {
            status.textContent = error.message;
            button.disabled = false;
        }
    });

    window.addEventListener('message', async (event) => {
        if (event.origin !== 'https://secure.helcim.app' || !checkoutToken ||
            event.data?.eventName !== 'helcim-pay-js-' + checkoutToken) return;

        if (event.data.eventStatus === 'SUCCESS') {
            checkoutToken = null;
            window.removeHelcimPayIframe();
            try {
                const message = typeof event.data.eventMessage === 'string'
                    ? JSON.parse(event.data.eventMessage) : event.data.eventMessage;
                transactionId = String(message?.data?.data?.transactionId ?? message?.data?.transactionId ?? '');
                if (!/^[1-9][0-9]{0,19}$/.test(transactionId)) throw new Error();
            } catch {
                status.textContent = 'Payment was submitted. Refresh to check your subscription or contact support before paying again.';
                return;
            }
            await confirm();
        } else if (event.data.eventStatus === 'HIDE' || event.data.eventStatus === 'ABORTED') {
            checkoutToken = null;
            window.removeHelcimPayIframe();
            status.textContent = event.data.eventStatus === 'ABORTED' ? 'The payment was declined. Try again.' : 'Checkout closed.';
            button.disabled = false;
        }
    });
})();
