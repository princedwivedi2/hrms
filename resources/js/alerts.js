import Swal from 'sweetalert2/dist/sweetalert2.js';
import 'sweetalert2/dist/sweetalert2.css';

const alerts = Swal.mixin({
    buttonsStyling: false,
    heightAuto: false,
    customClass: {
        popup: 'hr-swal',
        confirmButton: 'btn btn-primary',
        cancelButton: 'btn btn-light',
        actions: 'hr-swal-actions',
    },
});

document.addEventListener('DOMContentLoaded', () => {
    const confirmedForms = new WeakSet();
    let submittingForms = new WeakSet();
    let confirmationPending = false;

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;
        if (submittingForms.has(form)) {
            event.preventDefault();
            return;
        }

        const deletesRecord = form.elements.namedItem('_method')?.value?.toLowerCase() === 'delete';
        if ((form.hasAttribute('data-confirm') || deletesRecord) && !confirmedForms.has(form)) {
            event.preventDefault();
            if (confirmationPending) return;
            confirmationPending = true;
            const submitter = event.submitter;
            try {
                const result = await alerts.fire({
                    titleText: form.dataset.confirmTitle || (deletesRecord ? 'Delete record?' : 'Confirm action'),
                    text: form.dataset.confirm || 'Delete this record? This action may be permanent.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: form.dataset.confirmButton || (deletesRecord ? 'Delete' : 'Confirm'),
                    cancelButtonText: 'Cancel',
                    focusCancel: true,
                    allowOutsideClick: false,
                });
                if (result.isConfirmed && form.isConnected && (!submitter || submitter.form === form)) {
                    confirmedForms.add(form);
                    try {
                        // Keep the clicked action's name/value, validation and normal CSRF-protected submission.
                        form.requestSubmit(submitter || undefined);
                    } finally {
                        confirmedForms.delete(form);
                    }
                }
            } finally {
                confirmationPending = false;
            }
            return;
        }

        if (form.method.toLowerCase() === 'get') return;
        submittingForms.add(form);
        for (const button of Array.from(form.elements).filter((element) => element.matches('[data-busy]'))) {
            button.dataset.originalLabel = button.textContent;
            button.setAttribute('aria-busy', 'true');
            button.textContent = 'Saving…';
        }
    });

    window.addEventListener('pageshow', () => {
        submittingForms = new WeakSet();
        document.querySelectorAll('[data-busy][aria-busy]').forEach((button) => {
            button.removeAttribute('aria-busy');
            button.textContent = button.dataset.originalLabel;
        });
    });

    const showFeedback = async () => {
        const summary = document.getElementById('validation-summary');
        if (summary) {
            await alerts.fire({
                icon: 'error',
                titleText: 'Please check the form',
                text: [...summary.querySelectorAll('li')].map((item) => item.textContent).join('\n'),
                confirmButtonText: 'Review form',
            });
            summary.focus();
        }
        for (const message of document.querySelectorAll('[data-flash-alert]')) {
            const icon = message.dataset.flashAlert;
            const titles = { success: 'Success', error: 'Something went wrong', warning: 'Please review', info: 'Notice' };
            const result = alerts.fire({ icon, titleText: titles[icon], text: message.textContent.trim(), confirmButtonText: 'OK' });
            message.hidden = true;
            await result;
        }
    };
    showFeedback();
});
