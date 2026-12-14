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

if (window.Alpine) {
    registerFlutterwavePaymentForm();
} else {
    document.addEventListener('alpine:init', registerFlutterwavePaymentForm, { once: true });
}
