const registerFlutterwavePaymentForm = () => {
    window.Alpine.data('flutterwavePaymentForm', () => ({
        error: '',
        processing: false,

        async submitPayment() {
            this.error = '';
            this.processing = true;

            try {
                await this.$wire.start();
            } catch (error) {
                this.error = error instanceof Error ? error.message : 'Payment checkout could not be prepared. Please try again.';
            } finally {
                this.processing = false;
            }
        },
    }));
};

const registerVerificationEmailForm = () => {
    window.Alpine.data('verificationEmailForm', () => ({
        error: '',
        success: '',
        sending: false,

        async submit(event) {
            event.preventDefault();
            this.error = '';
            this.success = '';

            if (!navigator.onLine) {
                this.error = 'Your connection appears to be offline. Reconnect and try again.';
                return;
            }

            this.sending = true;
            const controller = new AbortController();
            const timeout = window.setTimeout(() => controller.abort(), 20000);

            try {
                const response = await fetch(event.target.action, {
                    method: 'POST',
                    body: new FormData(event.target),
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                    signal: controller.signal,
                });
                const payload = await response.json().catch(() => ({}));

                if (!response.ok) {
                    this.error = payload.message ?? 'We could not confirm the email request. Check your inbox before trying again.';
                    return;
                }

                this.success = payload.message ?? 'A new verification link has been sent to your email address.';
            } catch (error) {
                this.error = error.name === 'AbortError'
                    ? 'The request timed out on a weak connection. Check your inbox before trying again.'
                    : 'The connection was interrupted. We could not confirm whether the email was sent; check your inbox before trying again.';
            } finally {
                window.clearTimeout(timeout);
                this.sending = false;
            }
        },
    }));
};

if (window.Alpine) {
    registerFlutterwavePaymentForm();
    registerVerificationEmailForm();
} else {
    document.addEventListener('alpine:init', () => {
        registerFlutterwavePaymentForm();
        registerVerificationEmailForm();
    }, { once: true });
}
