import { Editor } from '@tiptap/core';
import Link from '@tiptap/extension-link';
import StarterKit from '@tiptap/starter-kit';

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

const registerAnnouncementEditor = () => {
    window.Alpine.data('announcementEditor', () => ({
        editor: null,
        linkOpen: false,
        linkUrl: '',
        linkError: '',
        toolbar: {},

        init() {
            this.$nextTick(() => {
                const component = this;
                this.editor = new Editor({
                    element: this.$refs.editor,
                    content: this.$refs.body.value || '<p></p>',
                    extensions: [
                        StarterKit.configure({
                            link: false,
                            heading: { levels: [1, 2, 3] },
                        }),
                        Link.configure({ openOnClick: false }),
                    ],
                    editorProps: {
                        attributes: {
                            id: 'announcement-body-editor',
                            class: 'min-h-40 rounded-b-md border border-slate-300 bg-white p-3 text-sm focus:outline-none',
                            role: 'textbox',
                            'aria-label': 'Message',
                            'aria-multiline': 'true',
                        },
                    },
                    onCreate: ({ editor }) => component.syncToolbar(editor),
                    onUpdate: ({ editor }) => {
                        component.storeBody(editor.getHTML());
                        component.syncToolbar(editor);
                    },
                    onSelectionUpdate: ({ editor }) => component.syncToolbar(editor),
                });
            });
        },

        destroy() {
            this.editor?.destroy();
        },

        storeBody(html) {
            this.$refs.body.value = html;
            this.$refs.body.dispatchEvent(new Event('input', { bubbles: true }));
        },

        setContent(html) {
            if (! this.editor) {
                return;
            }

            const content = html || '<p></p>';
            this.editor.commands.setContent(content, { emitUpdate: false });
            this.storeBody(html || '');
            this.syncToolbar(this.editor);
        },

        syncToolbar(editor) {
            this.toolbar = {
                bold: editor.isActive('bold'),
                italic: editor.isActive('italic'),
                heading: editor.isActive('heading', { level: 2 }),
                bulletList: editor.isActive('bulletList'),
                orderedList: editor.isActive('orderedList'),
                link: editor.isActive('link'),
            };
        },

        toggleBold() {
            this.editor?.chain().focus().toggleBold().run();
        },

        toggleItalic() {
            this.editor?.chain().focus().toggleItalic().run();
        },

        toggleHeading() {
            this.editor?.chain().focus().toggleHeading({ level: 2 }).run();
        },

        toggleBulletList() {
            this.editor?.chain().focus().toggleBulletList().run();
        },

        toggleOrderedList() {
            this.editor?.chain().focus().toggleOrderedList().run();
        },

        openLink() {
            if (! this.editor) {
                return;
            }

            this.linkUrl = this.editor.getAttributes('link').href || '';
            this.linkError = '';
            this.linkOpen = ! this.linkOpen;
        },

        applyLink() {
            this.linkError = '';

            if (! this.linkUrl.trim()) {
                this.editor.chain().focus().extendMarkRange('link').unsetLink().run();
                this.linkOpen = false;
                return;
            }

            try {
                const url = new URL(this.linkUrl.trim());
                if (! ['http:', 'https:', 'mailto:'].includes(url.protocol)) {
                    throw new Error('Unsupported link protocol.');
                }

                this.editor.chain().focus().extendMarkRange('link').setLink({ href: url.href }).run();
                this.linkOpen = false;
            } catch {
                this.linkError = 'Enter a valid http, https, or mailto link.';
            }
        },
    }));
};

if (window.Alpine) {
    registerFlutterwavePaymentForm();
    registerVerificationEmailForm();
    registerAnnouncementEditor();
} else {
    document.addEventListener('alpine:init', () => {
        registerFlutterwavePaymentForm();
        registerVerificationEmailForm();
        registerAnnouncementEditor();
    }, { once: true });
}
