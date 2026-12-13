const registerFlutterwavePaymentForm = () => {
    window.Alpine.data('flutterwavePaymentForm', (encryptionKey) => ({
        cardNumber: '',
        expiryMonth: '',
        expiryYear: '',
        cardCvv: '',
        pin: '',
        error: '',
        processing: false,

        async submitPayment() {
            this.error = '';
            this.processing = true;

            try {
                if (this.$wire.paymentMethod === 'card') {
                    if (!encryptionKey) {
                        throw new Error('Card payment is not configured. Please choose another method or contact support.');
                    }

                    const cardNumber = this.cardNumber.replace(/\D/g, '');
                    const month = Number(this.expiryMonth);
                    const year = this.expiryYear.trim();
                    if (!/^\d{12,19}$/.test(cardNumber)
                        || !Number.isInteger(month)
                        || month < 1
                        || month > 12
                        || !/^\d{2}(\d{2})?$/.test(year)
                        || !/^\d{3,4}$/.test(this.cardCvv.trim())) {
                        throw new Error('Enter a valid card number, expiry date, and security code.');
                    }

                    const encryptedCard = await this.encryptValues({
                        encrypted_card_number: cardNumber,
                        encrypted_expiry_month: String(month).padStart(2, '0'),
                        encrypted_expiry_year: year,
                        encrypted_cvv: this.cardCvv.trim(),
                    });

                    this.clearCard();
                    await this.$wire.set('encryptedCard', encryptedCard);
                }

                await this.$wire.start();
            } catch (error) {
                this.error = error instanceof Error ? error.message : 'Card encryption failed. Please try again.';
            } finally {
                this.processing = false;
            }
        },

        async submitAuthorization() {
            this.error = '';
            this.processing = true;

            try {
                if (this.$wire.paymentChallenge === 'requires_pin') {
                    const encryptedPin = await this.encryptValues({ encrypted_pin: this.pin.trim() });
                    this.pin = '';
                    await this.$wire.set('encryptedPin', encryptedPin);
                }

                await this.$wire.authorizePayment();
            } catch (error) {
                this.error = error instanceof Error ? error.message : 'Payment authorization failed. Please try again.';
            } finally {
                this.processing = false;
            }
        },

        clearCard() {
            this.cardNumber = '';
            this.expiryMonth = '';
            this.expiryYear = '';
            this.cardCvv = '';
        },

        async encryptValues(values) {
            if (!globalThis.crypto?.subtle) {
                throw new Error('Secure browser encryption is unavailable. Use a modern browser over HTTPS.');
            }

            const nonce = this.createNonce();
            const keyBytes = Uint8Array.from(atob(encryptionKey), (character) => character.charCodeAt(0));
            const key = await crypto.subtle.importKey('raw', keyBytes, { name: 'AES-GCM' }, false, ['encrypt']);
            const iv = new TextEncoder().encode(nonce);
            const encrypted = {};

            for (const [field, value] of Object.entries(values)) {
                if (!value) {
                    throw new Error('Complete all required payment details.');
                }

                const ciphertext = await crypto.subtle.encrypt(
                    { name: 'AES-GCM', iv },
                    key,
                    new TextEncoder().encode(value),
                );

                encrypted[field] = btoa(String.fromCharCode(...new Uint8Array(ciphertext)));
            }

            return { nonce, ...encrypted };
        },

        createNonce() {
            const characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
            const values = crypto.getRandomValues(new Uint8Array(12));

            return Array.from(values, (value) => characters[value % characters.length]).join('');
        },
    }));
};

if (window.Alpine) {
    registerFlutterwavePaymentForm();
} else {
    document.addEventListener('alpine:init', registerFlutterwavePaymentForm, { once: true });
}
